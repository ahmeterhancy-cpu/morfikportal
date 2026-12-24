<?php

namespace App\Services\Earnings;

use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Earning;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Satış paylarını yazar ve iadede geri alır. Üç pay: sistem, yönetici, eğitmen (yüzde, toplam 100).
 * Taban: müşterinin ödediği tutar (kupon indirimi düşülmüş, KDV dahil). Eğitmeni olmayan ürün pay üretmez.
 * Abonelik: eğitmen payı havuza girer, DistributePool ile eğitmenlere dağıtılır.
 */
class EarningsService
{
    /** Ayarlardaki varsayılan oranlar. @return array{system:int,manager:int,instructor:int} */
    public function defaults(): array
    {
        return [
            'system' => (int) setting('commission.system_pct', 15),
            'manager' => (int) setting('commission.manager_pct', 15),
            'instructor' => (int) setting('commission.instructor_pct', 70),
        ];
    }

    /** Üç oran birlikte dolu ve toplamı 100 ise ürün oranı, değilse varsayılan. */
    public function percentsFor(?object $product): array
    {
        $s = $product->share_system_pct ?? null;
        $m = $product->share_manager_pct ?? null;
        $i = $product->share_instructor_pct ?? null;
        if ($s !== null && $m !== null && $i !== null && $s + $m + $i === 100) {
            return ['system' => (int) $s, 'manager' => (int) $m, 'instructor' => (int) $i];
        }

        return $this->defaults();
    }

    /** Ödenmiş siparişin kalemlerine pay yazar. İdempotent. */
    public function record(Order $order): void
    {
        $items = $order->items()->with('purchasable')->get();
        $bases = $this->allocate($order, $items);
        $availableAt = ($order->paid_at ?? now())->copy()->addDays(max(0, (int) setting('commission.hold_days', 14)));

        DB::transaction(function () use ($items, $bases, $availableAt) {
            foreach ($items as $item) {
                if (Earning::where('order_item_id', $item->id)->exists()) {
                    continue;
                }
                $base = $bases[$item->id];
                $product = $item->purchasable;

                if ($product instanceof SubscriptionPlan) {
                    $this->rows($item, $base, $this->defaults(), null, null, 'subscription', $availableAt, pool: true);

                    continue;
                }

                [$instructorId, $course, $percents] = match (true) {
                    $product instanceof Course => [$product->instructor_id, $product, $this->percentsFor($product)],
                    $product instanceof CourseSession => [$product->course?->instructor_id, $product->course, $this->percentsFor($product->course)],
                    $product instanceof ConsultingPackage => [$product->instructor_id, null, $this->percentsFor($product)],
                    $product instanceof \App\Models\Product => [$product->instructor_id, null, $this->percentsFor($product)],
                    default => [null, null, null],
                };
                if (! $instructorId || ! $percents || $base <= 0) {
                    continue;
                }
                $this->rows($item, $base, $percents, $instructorId, $course?->id, 'sale', $availableAt, course: $course);
            }
        });
    }

    /** İadede payları geri alır: ödenmemiş satırlar iptal, ödenmişler için eksi düzeltme satırı açılır. */
    public function reverse(Order $order): void
    {
        $itemIds = $order->items()->pluck('id');

        DB::transaction(function () use ($itemIds) {
            Earning::whereIn('order_item_id', $itemIds)->whereIn('status', ['open', 'paid', 'distributed'])->where('kind', '!=', 'adjustment')->orderBy('id')->get()->each(function (Earning $e) {
                if ($e->status === 'paid') {
                    Earning::create([
                        'order_item_id' => $e->order_item_id, 'parent_id' => $e->id, 'party' => $e->party, 'user_id' => $e->user_id, 'course_id' => $e->course_id,
                        'kind' => 'adjustment', 'base_amount' => -$e->base_amount, 'pct' => $e->pct, 'amount' => -$e->amount, 'status' => 'open', 'available_at' => now(),
                    ]);
                    $e->update(['status' => 'reversed']);
                } else {
                    $e->update(['status' => 'reversed']);
                }
            });
        });
    }

    /** Kuponlu siparişte indirimi kalemlere orantılı dağıtır; kalan kuruş son kaleme. @return array<int,int> item_id => taban */
    private function allocate(Order $order, $items): array
    {
        $discount = (int) $order->discount_total;
        $sum = (int) $items->sum('total');
        $out = [];
        $left = $discount;
        $last = $items->last()?->id;
        foreach ($items as $item) {
            $cut = $item->id === $last ? $left : (int) ($sum > 0 ? floor($discount * $item->total / $sum) : 0);
            $left -= $cut;
            $out[$item->id] = max(0, $item->total - $cut);
        }

        return $out;
    }

    /** Çok eğitmenli kursta ($course) eğitmen payı kişilere bölünür (yüzde veya eşit; artan kuruş sorumluya), kişi başı bir satır. */
    private function rows(OrderItem $item, int $base, array $pct, ?int $instructorId, ?int $courseId, string $kind, $availableAt, bool $pool = false, ?Course $course = null): void
    {
        $manager = (int) floor($base * $pct['manager'] / 100);
        $instructor = (int) floor($base * $pct['instructor'] / 100);
        $system = $base - $manager - $instructor; // yuvarlama farkı sistemde kalır

        $common = ['order_item_id' => $item->id, 'kind' => $kind, 'base_amount' => $base, 'status' => 'open', 'available_at' => $availableAt];
        Earning::create($common + ['party' => 'system', 'pct' => $pct['system'], 'amount' => $system]);
        Earning::create($common + ['party' => 'manager', 'user_id' => $this->managerId(), 'pct' => $pct['manager'], 'amount' => $manager]);
        if ($pool) {
            Earning::create($common + ['party' => 'pool', 'user_id' => null, 'course_id' => $courseId, 'pct' => $pct['instructor'], 'amount' => $instructor]);

            return;
        }
        $split = $course ? $course->splitInstructorAmount($instructor) : [];
        foreach ($split ?: [$instructorId => $instructor] as $userId => $amount) {
            Earning::create($common + ['party' => 'instructor', 'user_id' => $userId, 'course_id' => $courseId, 'pct' => $pct['instructor'], 'amount' => $amount]);
        }
    }

    public function managerId(): ?int
    {
        $id = setting('commission.manager_user_id');

        return $id && User::whereKey($id)->exists() ? (int) $id : null;
    }
}

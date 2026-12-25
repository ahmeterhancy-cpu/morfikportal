<?php

namespace App\Actions\Checkout;

use App\Enums\EnrollmentSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ConsultingCredit;
use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Ticket;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Siparişi öder ve teslim eder (erişim, bilet, kredi, abonelik, kupon kullanımı).
 * İdempotent: aynı sipariş ikinci kez gelirse hiçbir şey çift yazılmaz.
 */
class CompleteOrder
{
    /**
     * @param  string  $provider  tiko | fake | bank_transfer
     * @return 'completed'|'already_paid'|'amount_mismatch'|'not_payable'
     */
    public function handle(Order $order, string $provider, ?string $reference, int $paidAmount, array $raw = [], ?int $approvedBy = null): string
    {
        return DB::transaction(function () use ($order, $provider, $reference, $paidAmount, $raw) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === OrderStatus::Paid) {
                return 'already_paid';
            }
            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                return 'not_payable'; // iptal/iade edilmiş siparişe ödeme işlenmez
            }
            if ($paidAmount !== $order->total) {
                $this->record($order, $provider, $reference, $paidAmount, PaymentStatus::Failed, $raw + ['reason' => 'amount_mismatch']);

                return 'amount_mismatch';
            }

            try {
                $this->record($order, $provider, $reference, $paidAmount, PaymentStatus::Succeeded, $raw, paid: true);
            } catch (QueryException) {
                return 'already_paid'; // aynı (provider, reference) daha önce işlendi
            }

            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now(), 'expires_at' => null, 'shipping_status' => $order->needsShipping() ? 'pending' : null]);

            foreach ($order->items()->with('purchasable')->get() as $item) {
                $this->deliver($order, $item);
            }

            if ($order->coupon_id) {
                $order->coupon?->increment('used_count');
                $order->coupon?->redemptions()->firstOrCreate(['order_id' => $order->id], ['user_id' => $order->user_id, 'amount' => $order->discount_total]);
            }

            app(\App\Services\Earnings\EarningsService::class)->record($order->refresh());

            event(new \App\Events\OrderPaid($order));

            return 'completed';
        });
    }

    private function record(Order $order, string $provider, ?string $reference, int $amount, PaymentStatus $status, array $raw, bool $paid = false): Payment
    {
        return Payment::create([
            'order_id' => $order->id, 'provider' => $provider, 'provider_reference' => $reference,
            'status' => $status, 'amount' => $amount, 'raw' => $raw, 'paid_at' => $paid ? now() : null,
        ]);
    }

    private function deliver(Order $order, OrderItem $item): void
    {
        $product = $item->purchasable;

        match (true) {
            $product instanceof Course => $this->grantCourse($order, $product, $item),
            $product instanceof CourseSession => $this->grantTicket($order, $product, $item),
            $product instanceof ConsultingPackage => ConsultingCredit::create([
                'user_id' => $order->user_id, 'consulting_package_id' => $product->id, 'order_item_id' => $item->id,
                'total' => $product->sessions_count, 'remaining' => $product->sessions_count,
                'expires_at' => now()->addDays($product->validity_days),
            ]),
            $product instanceof SubscriptionPlan => $this->grantSubscription($order, $product),
            default => null,
        };
    }

    private function grantCourse(Order $order, Course $course, OrderItem $item): void
    {
        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $order->user_id, 'course_id' => $course->id, 'source' => EnrollmentSource::Purchase],
            // Erişim süresi tanımlı online kursta bitiş tarihi yazılır (null = ömür boyu)
            ['order_item_id' => $item->id, 'starts_at' => now(), 'status' => 'active', 'ends_at' => $course->hasCurriculum() ? $course->accessEndsAt() : null]
        );
        // Eğitimle gelen birebir görüşme hakları (kalem başına bir kez; iade bu kalemle sıfırlanır)
        app(\App\Services\Booking\CourseMeetingCredits::class)->grant($order->user_id, $course, $item->id);

        // Yeniden satın alma: süresi dolmuş/iptal erişim yenilenir, süreli erişim kalan sürenin üstüne uzar
        if ($course->hasCurriculum() && ! $enrollment->wasRecentlyCreated && $enrollment->order_item_id !== $item->id) {
            $active = $enrollment->isActive();
            $lifetime = $active && $enrollment->ends_at === null; // ömür boyu erişim kısaltılmaz
            $endsAt = match (true) {
                $lifetime || ! $course->access_months => $active ? $enrollment->ends_at : null,
                default => $course->accessEndsAt($active ? $enrollment->ends_at : now()),
            };
            $enrollment->update([
                'order_item_id' => $item->id,
                'status' => 'active',
                'starts_at' => $active ? $enrollment->starts_at : now(),
                'ends_at' => $endsAt,
            ]);
        }
    }

    private function grantTicket(Order $order, CourseSession $session, OrderItem $item): void
    {
        $session = CourseSession::with('course')->whereKey($session->id)->lockForUpdate()->first();

        // Ödeme sırasında kontenjan dolmuşsa bilet yine verilir ama yönetime işaretlenir (iade/yeni oturum kararı elle).
        if (feature('event_capacity') && $session->remainingCapacity() === 0) {
            $item->update(['meta' => ($item->meta ?? []) + ['overbooked' => true]]);
        }

        Ticket::firstOrCreate(
            ['user_id' => $order->user_id, 'course_session_id' => $session->id],
            ['order_item_id' => $item->id, 'code' => strtoupper(Str::random(10)), 'status' => 'valid']
        );
        app(\App\Services\Events\WaitlistService::class)->markConverted($order->user_id, $session);
        $this->grantCourse($order, $session->course, $item);
    }

    private function grantSubscription(Order $order, SubscriptionPlan $plan): void
    {
        $active = Subscription::where('user_id', $order->user_id)->where('subscription_plan_id', $plan->id)
            ->where('status', 'active')->where('ends_at', '>', now())->orderByDesc('ends_at')->first();

        $start = $active ? $active->ends_at : now(); // süre bitmeden yenilenirse kalan süreye eklenir
        $end = $plan->period->value === 'yearly' ? $start->copy()->addYear() : $start->copy()->addMonth();

        Subscription::create(['user_id' => $order->user_id, 'subscription_plan_id' => $plan->id, 'order_id' => $order->id, 'starts_at' => $start, 'ends_at' => $end, 'status' => 'active']);
    }
}

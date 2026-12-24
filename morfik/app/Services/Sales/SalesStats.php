<?php

namespace App\Services\Sales;

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Raporlar ve gösterge paneli için satış hesapları. Ciro = ödenmiş (iade edilmemiş) siparişlerin
 * ödenen tutarı, ödeme tarihine göre. Kupon indirimi kalemlere tutarlarıyla orantılı dağıtılır;
 * kargo ücreti ayrı satırdır. Tutarlar kuruş.
 */
class SalesStats
{
    /** @return array<string, string> rapor grubu => etiket (kargo dahil) */
    public static function groups(): array
    {
        return SalesGroups::labels() + ['shipping' => __('Kargo ücreti')];
    }

    public function paidOrders(CarbonInterface $from, CarbonInterface $to)
    {
        return Order::where('status', OrderStatus::Paid->value)->whereBetween('paid_at', [$from, $to]);
    }

    /**
     * Ödenen tutarın kalemlere dağılımı.
     *
     * @return Collection<int, object{type: string, key: string, title: string, amount: int, quantity: int, paid_at: Carbon}>
     */
    public function lines(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $out = collect();
        foreach ($this->paidOrders($from, $to)->with('items')->get(['id', 'total', 'shipping_total', 'paid_at']) as $order) {
            $shipping = (int) $order->shipping_total;
            $net = max(0, (int) $order->total - $shipping);
            $gross = max(1, (int) $order->items->sum('total'));
            $left = $net;
            $count = $order->items->count();
            foreach ($order->items->values() as $i => $item) {
                $amount = $i === $count - 1 ? $left : (int) round($net * $item->total / $gross);
                $left -= $amount;
                $out->push((object) ['type' => $item->purchasable_type, 'key' => $item->purchasable_type.':'.$item->purchasable_id, 'title' => $item->title, 'amount' => $amount, 'quantity' => (int) $item->quantity, 'paid_at' => $order->paid_at]);
            }
            if ($shipping > 0) {
                $out->push((object) ['type' => 'shipping', 'key' => 'shipping', 'title' => __('Kargo ücreti'), 'amount' => $shipping, 'quantity' => 1, 'paid_at' => $order->paid_at]);
            }
        }

        return $out;
    }

    /** @return array{revenue: int, count: int, average: int, discounts: int, shipping: int, refunds: int, refund_count: int, students: int} */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = $this->paidOrders($from, $to)->selectRaw('count(*) as c, coalesce(sum(total),0) as t, coalesce(sum(discount_total),0) as d, coalesce(sum(shipping_total),0) as s')->first();
        $refunds = Order::where('status', OrderStatus::Refunded->value)->whereBetween('refunded_at', [$from, $to])->selectRaw('count(*) as c, coalesce(sum(total),0) as t')->first();
        $count = (int) $row->c;

        return [
            'revenue' => (int) $row->t, 'count' => $count, 'average' => $count ? intdiv((int) $row->t, $count) : 0,
            'discounts' => (int) $row->d, 'shipping' => (int) $row->s,
            'refunds' => (int) $refunds->t, 'refund_count' => (int) $refunds->c,
            'students' => User::role('ogrenci')->whereBetween('created_at', [$from, $to])->count(),
        ];
    }

    /** Aynı uzunlukta önceki dönem. @return array{0: Carbon, 1: Carbon} */
    public static function previous(CarbonInterface $from, CarbonInterface $to): array
    {
        $seconds = max(1, $to->getTimestamp() - $from->getTimestamp());

        return [Carbon::parse($from)->subSeconds($seconds + 1), Carbon::parse($from)->subSecond()];
    }

    /** "+12%" / "−5%" / null (karşılaştırma yoksa). */
    public static function trend(int $current, int $previous): ?string
    {
        if ($previous <= 0) {
            return $current > 0 ? __('yeni') : null;
        }
        $pct = (int) round(($current - $previous) / $previous * 100);

        return ($pct >= 0 ? '+' : '−').abs($pct).'%';
    }

    /**
     * Zaman serisi: 62 güne kadar günlük, daha uzunsa aylık.
     *
     * @return array{unit: string, points: list<array{key: string, label: string, total: int, count: int}>, max: int}
     */
    public function series(CarbonInterface $from, CarbonInterface $to): array
    {
        $daily = $from->diffInDays($to) <= 62;
        $fmt = $daily ? 'Y-m-d' : 'Y-m';
        $buckets = [];
        for ($d = Carbon::parse($from)->startOfDay(); $d->lte($to); $daily ? $d->addDay() : $d->addMonthNoOverflow()->startOfMonth()) {
            $buckets[$d->format($fmt)] = ['key' => $d->format($fmt), 'label' => $daily ? $d->format('d.m') : $d->locale('tr')->translatedFormat('M y'), 'total' => 0, 'count' => 0];
        }
        foreach ($this->paidOrders($from, $to)->get(['paid_at', 'total']) as $o) {
            $k = $o->paid_at->format($fmt);
            if (isset($buckets[$k])) {
                $buckets[$k]['total'] += (int) $o->total;
                $buckets[$k]['count']++;
            }
        }

        return ['unit' => $daily ? 'day' : 'month', 'points' => array_values($buckets), 'max' => max([1, ...array_column($buckets, 'total')])];
    }

    /** @return list<array{type: string, label: string, amount: int, quantity: int, pct: int}> */
    public function byGroup(Collection $lines): array
    {
        $total = max(1, (int) $lines->sum('amount'));
        $rows = [];
        foreach (self::groups() as $type => $label) {
            $g = $lines->where('type', $type);
            if ($g->isEmpty()) {
                continue;
            }
            $amount = (int) $g->sum('amount');
            $rows[] = ['type' => $type, 'label' => $label, 'amount' => $amount, 'quantity' => (int) $g->sum('quantity'), 'pct' => (int) round($amount / $total * 100)];
        }
        usort($rows, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        return $rows;
    }

    /** @return list<array{type: string, title: string, amount: int, quantity: int, pct: float}> */
    public function topSellers(Collection $lines, int $limit = 10): array
    {
        $rows = $lines->where('type', '!=', 'shipping')->groupBy('key')
            ->map(fn ($g) => ['type' => $g->first()->type, 'title' => $g->first()->title, 'amount' => (int) $g->sum('amount'), 'quantity' => (int) $g->sum('quantity')])
            ->sortByDesc('amount')->take($limit)->values();
        $max = max(1, (int) $rows->max('amount'));

        return $rows->map(fn ($r) => $r + ['pct' => round($r['amount'] / $max * 100, 1)])->all();
    }

    /** @return list<array{method: ?string, label: string, count: int, amount: int, pct: int}> */
    public function byMethod(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = $this->paidOrders($from, $to)->select('payment_method', DB::raw('count(*) as c'), DB::raw('sum(total) as t'))->groupBy('payment_method')->get();
        $total = max(1, (int) $rows->sum('t'));

        return $rows->map(fn ($r) => ['method' => $r->payment_method?->value, 'label' => $r->payment_method?->label() ?? __('Ücretsiz'), 'count' => (int) $r->c, 'amount' => (int) $r->t, 'pct' => (int) round($r->t / $total * 100)])
            ->sortByDesc('amount')->values()->all();
    }

    /** Dönemde ödenen siparişlerde kullanılan kuponlar. */
    public function coupons(CarbonInterface $from, CarbonInterface $to, int $limit = 10): array
    {
        return DB::table('orders')->where('status', OrderStatus::Paid->value)->whereBetween('paid_at', [$from, $to])->whereNotNull('coupon_code')
            ->groupBy('coupon_code')->selectRaw('coupon_code as code, count(*) as uses, sum(discount_total) as discount, sum(total) as revenue')
            ->orderByDesc('uses')->limit($limit)->get()
            ->map(fn ($r) => ['code' => $r->code, 'uses' => (int) $r->uses, 'discount' => (int) $r->discount, 'revenue' => (int) $r->revenue])->all();
    }

    /** Sepet → sipariş → ödeme (ziyaret sayısı sunucuda tutulmaz; GA4'te). */
    public function funnel(CarbonInterface $from, CarbonInterface $to): array
    {
        $carts = Cart::whereBetween('created_at', [$from, $to])->count();
        $orders = Order::whereBetween('created_at', [$from, $to])->count();
        $paid = Order::whereBetween('created_at', [$from, $to])->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Refunded->value])->count();
        $steps = [['label' => __('Sepet oluşturuldu'), 'value' => max($carts, $orders)], ['label' => __('Sipariş verildi'), 'value' => $orders], ['label' => __('Ödendi'), 'value' => $paid]];
        $max = max(1, $steps[0]['value']);

        return ['steps' => array_map(fn ($s) => $s + ['pct' => round($s['value'] / $max * 100, 1)], $steps), 'conversion' => $steps[0]['value'] ? round($paid / $steps[0]['value'] * 100, 1) : 0];
    }

    /** Kurs bazında tamamlama (en çok kayıtlı kurslar). */
    public function completion(int $limit = 8): array
    {
        return DB::table('enrollments as e')->join('courses as c', 'c.id', '=', 'e.course_id')
            ->where('e.status', '!=', 'revoked')->whereNull('c.deleted_at')
            ->groupBy('c.id', 'c.title')
            ->selectRaw('c.title, count(*) as total, sum(case when e.completed_at is not null then 1 else 0 end) as done')
            ->orderByDesc('total')->limit($limit)->get()
            ->map(fn ($r) => ['title' => $r->title, 'total' => (int) $r->total, 'done' => (int) $r->done, 'rate' => $r->total ? (int) round($r->done / $r->total * 100) : 0])
            ->all();
    }

    /**
     * Son N ayın cirosu, gruplara göre yığılmış.
     *
     * @return array{months: list<array{label: string, total: int, parts: array<string, int>}>, max: int, groups: array<string, string>}
     */
    public function monthly(int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonthsNoOverflow($months - 1);
        $groups = self::groups();
        $buckets = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $start->copy()->addMonthsNoOverflow($i);
            $buckets[$m->format('Y-m')] = ['label' => $m->locale('tr')->translatedFormat('M'), 'total' => 0, 'parts' => array_fill_keys(array_keys($groups), 0)];
        }
        foreach ($this->lines($start, now()->endOfMonth()) as $line) {
            $k = $line->paid_at->format('Y-m');
            if (isset($buckets[$k])) {
                $buckets[$k]['parts'][$line->type] = ($buckets[$k]['parts'][$line->type] ?? 0) + $line->amount;
                $buckets[$k]['total'] += $line->amount;
            }
        }
        $used = array_keys(array_filter($groups, fn ($label, $type) => array_sum(array_column(array_column($buckets, 'parts'), $type)) > 0, ARRAY_FILTER_USE_BOTH));

        return ['months' => array_values($buckets), 'max' => max([1, ...array_column($buckets, 'total')]), 'groups' => array_intersect_key($groups, array_flip($used))];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        $from = Carbon::parse($request->query('baslangic', now()->subDays(29)->toDateString()))->startOfDay();
        $to = Carbon::parse($request->query('bitis', now()->toDateString()))->endOfDay();
        $paid = fn () => Order::where('status', OrderStatus::Paid->value)->whereBetween('paid_at', [$from, $to]);

        $daily = $paid()->get(['paid_at', 'total'])->groupBy(fn ($o) => $o->paid_at->format('Y-m-d'))->map(fn ($g) => ['count' => $g->count(), 'total' => $g->sum('total')])->sortKeys();

        $byType = OrderItem::select('purchasable_type', DB::raw('count(*) as c'), DB::raw('sum(total) as t'))
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Paid->value)->whereBetween('paid_at', [$from, $to]))
            ->groupBy('purchasable_type')->get();

        $top = OrderItem::select('title', DB::raw('count(*) as c'), DB::raw('sum(total) as t'))
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Paid->value)->whereBetween('paid_at', [$from, $to]))
            ->groupBy('title')->orderByDesc('t')->limit(10)->get();

        $coupons = $paid()->whereNotNull('coupon_code')->select('coupon_code', DB::raw('count(*) as c'), DB::raw('sum(discount_total) as d'))->groupBy('coupon_code')->orderByDesc('c')->get();

        return view('admin.reports', [
            'from' => $from, 'to' => $to, 'daily' => $daily, 'byType' => $byType, 'top' => $top, 'coupons' => $coupons,
            'total' => $paid()->sum('total'), 'count' => $paid()->count(), 'discounts' => $paid()->sum('discount_total'),
            'byMethod' => $paid()->select('payment_method', DB::raw('count(*) as c'), DB::raw('sum(total) as t'))->groupBy('payment_method')->get(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Panel;

use App\Actions\Orders\CancelPendingOrder;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Sales\OrderPdf;
use Illuminate\Http\Request;

/** Siparişlerim: liste, ayrıntı, sipariş özeti PDF, bekleyen siparişi iptal. Başkasının siparişi 404. */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = OrderStatus::tryFrom((string) $request->query('durum'));
        $base = $request->user()->orders();

        return view('panel.orders', [
            'orders' => (clone $base)->with('items')->when($status, fn ($q) => $q->where('status', $status->value))->latest()->paginate(15)->withQueryString(),
            'status' => $status?->value ?? '',
            'counts' => (clone $base)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all(),
            'spent' => (int) (clone $base)->where('status', OrderStatus::Paid->value)->sum('total'),
        ]);
    }

    public function show(Request $request, string $number)
    {
        $order = $this->own($request, $number)->load(['items', 'invoices', 'bankTransfers']);

        return view('panel.order', ['order' => $order, 'invoice' => $order->invoices->sortByDesc('id')->first()]);
    }

    public function pdf(Request $request, string $number, OrderPdf $pdf)
    {
        return $pdf->download($this->own($request, $number));
    }

    public function cancel(Request $request, string $number, CancelPendingOrder $cancel)
    {
        $order = $this->own($request, $number);

        return $cancel->handle($order, $request->user(), __('Müşteri iptal etti'))
            ? redirect()->route('panel.orders.show', $order->number)->with('status', __('Siparişiniz iptal edildi.'))
            : back()->with('error', __('Bu sipariş artık iptal edilemez.'));
    }

    private function own(Request $request, string $number): Order
    {
        return Order::where('number', $number)->where('user_id', $request->user()->id)->firstOrFail();
    }
}

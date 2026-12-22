<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Checkout\ApproveBankTransfer;
use App\Actions\Orders\RefundOrder;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.orders.index', ['orders' => $this->query($request)->with('user')->latest('id')->paginate(25)->withQueryString(), 'f' => $request->only('q', 'durum', 'yontem', 'baslangic', 'bitis')]);
    }

    public function show(Request $request, Order $order)
    {
        $this->adminOnly($request);

        return view('admin.orders.show', ['order' => $order->load(['user', 'items', 'payments', 'bankTransfers.approver', 'coupon'])]);
    }

    public function approve(Request $request, Order $order, ApproveBankTransfer $approve)
    {
        $this->adminOnly($request);
        $result = $approve->handle($order, $request->user());

        return back()->with($result === 'completed' ? 'status' : 'error', match ($result) {
            'completed' => __('Havale onaylandı, erişim açıldı.'),
            'already_paid' => __('Sipariş zaten ödenmiş.'),
            default => __('Sipariş onaylanamadı (durum: :s).', ['s' => $result]),
        });
    }

    public function reject(Request $request, Order $order, ApproveBankTransfer $approve)
    {
        $this->adminOnly($request);
        $approve->reject($order, $request->user(), $request->input('note'));

        return back()->with('status', __('Sipariş iptal edildi.'));
    }

    public function cancel(Request $request, Order $order)
    {
        $this->adminOnly($request);
        if (in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

            return back()->with('status', __('Sipariş iptal edildi.'));
        }

        return back()->with('error', __('Yalnız bekleyen veya başarısız sipariş iptal edilir.'));
    }

    public function refund(Request $request, Order $order, RefundOrder $refund)
    {
        $this->adminOnly($request);
        $result = $refund->handle($order);

        return back()->with($result === 'not_refundable' ? 'error' : 'status', match ($result) {
            'refunded' => __('Sipariş iade edildi ve teslimat geri alındı.'),
            'manual_refund_needed' => __('Teslimat geri alındı; kart iadesini ödeme sağlayıcı panelinden elle yapın.'),
            default => __('Yalnız ödenmiş sipariş iade edilir.'),
        });
    }

    /** Kargo firması ve takip numarası girilir; müşteriye bildirim gider (yeniden kayıtta tekrar gitmez). */
    public function ship(Request $request, Order $order)
    {
        $this->adminOnly($request);
        abort_unless($order->status === OrderStatus::Paid && $order->needsShipping(), 404);
        $data = $request->validate(['carrier' => ['required', 'string', 'max:60'], 'tracking_number' => ['required', 'string', 'max:80']], [], ['carrier' => 'kargo firması', 'tracking_number' => 'takip numarası']);

        $first = $order->shipping_status !== 'shipped';
        $order->update($data + ['shipping_status' => 'shipped', 'shipped_at' => $order->shipped_at ?? now()]);
        if ($first) {
            app(\App\Services\Messaging\Notifier::class)->orderShipped($order);
        }

        return back()->with('status', $first ? __('Kargo bilgisi kaydedildi, müşteriye bildirildi.') : __('Kargo bilgisi güncellendi.'));
    }

    public function receipt(Request $request, BankTransfer $transfer)
    {
        $this->adminOnly($request);
        abort_unless($transfer->receipt_path && Storage::disk('local')->exists($transfer->receipt_path), 404);

        return Storage::disk('local')->download($transfer->receipt_path);
    }

    public function export(Request $request)
    {
        $this->adminOnly($request);
        $orders = $this->query($request)->with('user')->latest('id')->get();

        return response()->streamDownload(function () use ($orders) {
            $w = new CsvWriter;
            $w->openToFile('php://output');
            $w->addRow(Row::fromValues(['Sipariş', 'Tarih', 'Müşteri', 'E-posta', 'Durum', 'Yöntem', 'Ara toplam', 'İndirim', 'Toplam', 'Kupon']));
            foreach ($orders as $o) {
                $w->addRow(Row::fromValues([$o->number, $o->created_at->format('d.m.Y H:i'), $o->user->name, $o->user->email, $o->status->label(), $o->payment_method?->label(), $o->subtotal / 100, $o->discount_total / 100, $o->total / 100, $o->coupon_code]));
            }
            $w->close();
        }, 'siparisler.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request)
    {
        return Order::query()
            ->when($request->query('durum'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('yontem'), fn ($q, $v) => $q->where('payment_method', $v))
            ->when($request->query('baslangic'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->query('bitis'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('number', 'like', "%{$t}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%"))));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}

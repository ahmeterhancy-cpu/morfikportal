<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Checkout\ApproveBankTransfer;
use App\Actions\Orders\CancelPendingOrder;
use App\Actions\Orders\RefundOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sales\InvoiceRequest;
use App\Http\Requests\Admin\Sales\OrderNoteRequest;
use App\Http\Requests\Admin\Sales\RefundRequest;
use App\Models\BankTransfer;
use App\Models\ConsultingCredit;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Services\Messaging\Notifier;
use App\Services\Sales\OrderFilter;
use App\Services\Sales\OrderPdf;
use App\Services\Sales\SalesGroups;
use App\Services\Sales\SpreadsheetExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Siparişler & Ödemeler (yalnız yönetici). İş kuralları Actions altında. */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $f = OrderFilter::fromRequest($request->query());
        $base = OrderFilter::base($f);

        $counts = (clone $base)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        $counts[''] = array_sum($counts);

        return view('admin.orders.index', [
            'orders' => OrderFilter::apply($f)->with(['user', 'items', 'bankTransfers'])->latest('id')->paginate(25)->withQueryString(),
            'f' => $f,
            'counts' => $counts,
            'kpis' => [
                'revenue' => (int) (clone $base)->where('status', OrderStatus::Paid->value)->sum('total'),
                'paid' => (int) ($counts[OrderStatus::Paid->value] ?? 0),
                'awaiting' => (clone $base)->where('status', OrderStatus::Pending->value)->where('payment_method', PaymentMethod::BankTransfer->value)->count(),
                'shipping' => (clone $base)->where('status', OrderStatus::Paid->value)->where('shipping_status', 'pending')->count(),
                'refunds' => (int) (clone $base)->where('status', OrderStatus::Refunded->value)->sum('total'),
            ],
            'periods' => OrderFilter::periods(),
            'types' => SalesGroups::labels(),
        ]);
    }

    public function show(Request $request, Order $order)
    {
        $this->adminOnly($request);
        $order->load(['user', 'items.purchasable', 'payments', 'bankTransfers.approver', 'coupon', 'invoices', 'refunder', 'events' => fn ($q) => $q->with('user')->latest('id')]);
        $itemIds = $order->items->pluck('id');

        return view('admin.orders.show', [
            'order' => $order,
            'enrollments' => Enrollment::with('course')->whereIn('order_item_id', $itemIds)->get(),
            'tickets' => Ticket::with('session.course')->whereIn('order_item_id', $itemIds)->get(),
            'credits' => ConsultingCredit::with(['package', 'course'])->whereIn('order_item_id', $itemIds)->get(),
            'subscriptions' => Subscription::with('plan')->where('order_id', $order->id)->get(),
            'invoice' => $order->invoices->sortByDesc('id')->first(),
            'otherOrders' => Order::where('user_id', $order->user_id)->whereKeyNot($order->id)->count(),
        ]);
    }

    public function approve(Request $request, Order $order, ApproveBankTransfer $approve)
    {
        $this->adminOnly($request);
        $result = $approve->handle($order, $request->user());
        if ($result === 'completed') {
            OrderEvent::record($order, 'approved', $request->user());
        }

        return back()->with($result === 'completed' ? 'status' : 'error', match ($result) {
            'completed' => __(':n havalesi onaylandı, erişim açıldı.', ['n' => $order->number]),
            'already_paid' => __('Sipariş zaten ödenmiş.'),
            default => __('Sipariş onaylanamadı (durum: :s).', ['s' => $result]),
        });
    }

    public function reject(Request $request, Order $order, ApproveBankTransfer $approve)
    {
        $this->adminOnly($request);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
        $wasPending = $order->status === OrderStatus::Pending;
        $approve->reject($order, $request->user(), $note);
        if ($wasPending) {
            OrderEvent::record($order, 'rejected', $request->user(), $note);
        }

        return back()->with('status', __('Sipariş iptal edildi.'));
    }

    public function cancel(Request $request, Order $order, CancelPendingOrder $cancel)
    {
        $this->adminOnly($request);

        return $cancel->handle($order, $request->user())
            ? back()->with('status', __('Sipariş iptal edildi.'))
            : back()->with('error', __('Yalnız bekleyen veya başarısız sipariş iptal edilir.'));
    }

    public function refund(RefundRequest $request, Order $order, RefundOrder $refund)
    {
        $result = $refund->handle($order, $request->user(), $request->validated('reason'), $request->validated('reference'));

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
        OrderEvent::record($order, 'shipped', $request->user(), $data['carrier'].' · '.$data['tracking_number']);
        if ($first) {
            app(Notifier::class)->orderShipped($order);
        }

        return back()->with('status', $first ? __('Kargo bilgisi kaydedildi, müşteriye bildirildi.') : __('Kargo bilgisi güncellendi.'));
    }

    public function note(OrderNoteRequest $request, Order $order)
    {
        $order->update(['admin_note' => $request->validated('admin_note')]);
        OrderEvent::record($order, 'note', $request->user());

        return back()->with('status', __('Not kaydedildi.'));
    }

    /** Fatura muhasebede kesilir; burada yalnız numara/tarih tutulur (müşterinin sipariş özetinde görünür). */
    public function invoice(InvoiceRequest $request, Order $order)
    {
        $number = $request->validated('number');
        $invoice = $order->invoices()->latest('id')->first();
        if (blank($number)) {
            $invoice?->delete();
        } else {
            $order->invoices()->updateOrCreate(['id' => $invoice?->id], ['number' => $number, 'issued_at' => $request->validated('issued_at')]);
        }
        OrderEvent::record($order, 'invoice', $request->user(), $number);

        return back()->with('status', __('Fatura bilgisi kaydedildi.'));
    }

    public function pdf(Request $request, Order $order, OrderPdf $pdf)
    {
        $this->adminOnly($request);

        return $pdf->download($order);
    }

    public function receipt(Request $request, BankTransfer $transfer)
    {
        $this->adminOnly($request);
        abort_unless($transfer->receipt_path && Storage::disk('local')->exists($transfer->receipt_path), 404);

        return Storage::disk('local')->download($transfer->receipt_path);
    }

    /** CSV (varsayılan) veya XLSX; listedeki süzgeçlerle. */
    public function export(Request $request, SpreadsheetExporter $exporter)
    {
        $this->adminOnly($request);
        $query = OrderFilter::apply(OrderFilter::fromRequest($request->query()))->with(['user', 'items', 'invoices'])->latest('id');

        $rows = function () use ($query) {
            yield ['Sipariş', 'Tarih', 'Müşteri', 'E-posta', 'Telefon', 'Ürünler', 'Durum', 'Yöntem', 'Ara toplam (TL)', 'İndirim (TL)', 'Kargo (TL)', 'Toplam (TL)', 'Kupon', 'Ödeme tarihi', 'Fatura no', 'Vergi dairesi', 'Vergi/T.C. no', 'Kargo durumu', 'Takip no'];
            foreach ($query->lazy(200) as $o) {
                yield [
                    $o->number, $o->created_at->format('d.m.Y H:i'), $o->billing['name'] ?? $o->user->name, $o->user->email, $o->billing['phone'] ?? $o->user->phone,
                    $o->items->map(fn ($i) => $i->title.($i->quantity > 1 ? ' ×'.$i->quantity : ''))->join(' + '),
                    $o->status->label(), $o->payment_method?->label(),
                    $o->subtotal / 100, $o->discount_total / 100, $o->shipping_total / 100, $o->total / 100, $o->coupon_code,
                    $o->paid_at?->format('d.m.Y H:i'), $o->invoices->sortByDesc('id')->first()?->number,
                    $o->billing['tax_office'] ?? null, $o->billing['tax_number'] ?? null, $o->shippingStatusLabel(), $o->tracking_number,
                ];
            }
        };

        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';

        return $exporter->download('siparisler-'.now()->format('Y-m-d'), ['Siparişler' => $rows()], $format);
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}

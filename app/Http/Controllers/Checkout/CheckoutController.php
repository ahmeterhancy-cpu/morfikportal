<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CompleteOrder;
use App\Actions\Checkout\PlaceOrder;
use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Cart\CartManager;
use App\Services\Cart\CartSummary;
use App\Services\Payment\FakeGateway;
use App\Support\Legal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function show(Request $request, CartManager $carts)
    {
        $summary = CartSummary::for($carts->current(), $request->user());
        if ($summary->lines->isEmpty()) {
            return redirect('/sepet');
        }
        if (! Legal::checkoutOpen()) {
            return redirect('/sepet')->with('cart_error', __('Satın alma şu an kapalı: yasal metinler henüz yayımlanmadı.'));
        }

        return view('checkout.checkout', ['summary' => $summary, 'user' => $request->user(), 'bankEnabled' => (bool) setting('payment.bank_transfer_enabled', true), 'cardEnabled' => (bool) setting('payment.card_enabled', true)]);
    }

    public function store(Request $request, PlaceOrder $place, PaymentGateway $gateway)
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(['card', 'bank_transfer'])],
            'billing_name' => ['required', 'string', 'max:160'],
            'billing_phone' => ['required', 'string', 'max:30'],
            'billing_address' => ['nullable', 'string', 'max:500'],
            'billing_tax_office' => ['nullable', 'string', 'max:120'],
            'billing_tax_number' => ['nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:1000'],
            'terms' => ['accepted'],
        ], [], ['billing_name' => 'fatura adı', 'billing_phone' => 'telefon', 'terms' => 'sözleşme onayı']);

        $method = PaymentMethod::from($data['method']);
        if (($method === PaymentMethod::Card && ! setting('payment.card_enabled', true)) || ($method === PaymentMethod::BankTransfer && ! setting('payment.bank_transfer_enabled', true))) {
            return back()->withInput()->with('cart_error', __('Bu ödeme yöntemi şu an kapalı.'));
        }

        try {
            $order = $place->handle($request->user(), $method, [
                'name' => $data['billing_name'], 'phone' => $data['billing_phone'], 'email' => $request->user()->email,
                'address' => $data['billing_address'] ?? null, 'tax_office' => $data['billing_tax_office'] ?? null, 'tax_number' => $data['billing_tax_number'] ?? null,
            ], $data['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return redirect('/sepet')->with('cart_error', $e->getMessage());
        }

        // Onay kaydı: mesafeli satış + ön bilgilendirme kabul edildi
        \App\Models\Consent::create(['user_id' => $request->user()->id, 'type' => 'kvkk', 'granted' => true, 'version' => 'order:'.$order->number, 'ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 250)]);

        if ($method === PaymentMethod::BankTransfer) {
            return redirect('/odeme/havale/'.$order->number);
        }

        return redirect()->away($gateway->start($order, $request)->redirectUrl);
    }

    /** Sağlayıcıdan dönen kullanıcıya sonuç gösterilir; erişim yalnız callback ile açılır. */
    public function result(Request $request, string $number)
    {
        $order = Order::where('number', $number)->where('user_id', $request->user()->id)->with('items')->firstOrFail();

        return view('checkout.result', ['order' => $order]);
    }

    public function bank(Request $request, string $number)
    {
        $order = Order::where('number', $number)->where('user_id', $request->user()->id)->with(['items', 'bankTransfers'])->firstOrFail();
        abort_unless($order->payment_method === PaymentMethod::BankTransfer, 404);

        return view('checkout.bank', ['order' => $order, 'accounts' => (array) setting('payment.bank_accounts', [])]);
    }

    public function receipt(Request $request, string $number)
    {
        $order = Order::where('number', $number)->where('user_id', $request->user()->id)->where('status', OrderStatus::Pending->value)->firstOrFail();
        $request->validate(['receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'], 'note' => ['nullable', 'string', 'max:500']], [], ['receipt' => 'dekont']);

        $path = $request->file('receipt')->store('receipts/'.$order->number); // storage/app/private (herkese açık değil)
        $order->bankTransfers()->create(['receipt_path' => $path, 'note' => $request->input('note')]);

        return back()->with('status', __('Dekontunuz alındı. Kontrol edilince siparişiniz onaylanacak.'));
    }

    /** Yerel sahte ödeme ekranı (yalnız PAYMENT_DRIVER=fake). */
    public function fake(Request $request, string $number)
    {
        abort_unless(config('morfik.payment.driver') === 'fake', 404);
        $order = Order::where('number', $number)->where('user_id', $request->user()->id)->firstOrFail();
        $reference = 'FAKE-'.$order->number;

        $sign = fn (string $status) => FakeGateway::sign($order->number, $reference, $order->total, $status);

        return view('checkout.fake', ['order' => $order, 'reference' => $reference, 'hashes' => ['success' => $sign('success'), 'failed' => $sign('failed')]]);
    }
}

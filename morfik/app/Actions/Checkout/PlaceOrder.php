<?php

namespace App\Actions\Checkout;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart\CartManager;
use App\Services\Cart\CartSummary;
use App\Support\Legal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Sepetten bekleyen (pending) sipariş üretir. Fiyatlar sepetten değil, burada yeniden hesaplanır. */
class PlaceOrder
{
    public function __construct(private CartManager $carts) {}

    /**
     * @param  array<string, mixed>  $billing
     * @param  array<string, mixed>|null  $shipping  teslimat adresi (sepette fiziksel ürün varsa zorunlu; region: kktc|tr)
     */
    public function handle(User $user, PaymentMethod $method, array $billing, ?string $note = null, ?array $shipping = null): Order
    {
        if (! Legal::checkoutOpen()) {
            throw new InvalidArgumentException(__('Satın alma şu an kapalı: yasal metinler henüz yayımlanmadı.'));
        }
        if (! $user->hasVerifiedEmail()) {
            throw new InvalidArgumentException(__('Satın almak için e-posta adresinizi doğrulayın.'));
        }

        $cart = $this->carts->current();
        $summary = CartSummary::for($cart, $user);
        if ($summary->lines->isEmpty()) {
            throw new InvalidArgumentException(__('Sepetiniz boş.'));
        }

        // Sepetteki her ürün hâlâ satın alınabilir mi (kontenjan, yayın durumu, mükerrer sahiplik)?
        foreach ($summary->lines as $line) {
            $this->carts->assertPurchasable($line['model'], $line['quantity']);
        }

        // Kargo: yalnız fiziksel ürün varsa; ücret kupon sonrası ürün tutarına göre (indirim kargoya uygulanmaz)
        $shippingFee = 0;
        if ($summary->hasPhysical()) {
            if (! $shipping || blank($shipping['region'] ?? null)) {
                throw new InvalidArgumentException(__('Teslimat adresini girin.'));
            }
            $shippingFee = app(\App\Services\Shop\Shipping::class)->fee($shipping['region'], $summary->total);
        } else {
            $shipping = null;
        }

        $order = DB::transaction(function () use ($user, $method, $billing, $note, $summary, $cart, $shipping, $shippingFee) {
            $order = Order::create([
                'number' => 'T'.Str::upper(Str::random(12)), // geçici; id'den üretilir
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'subtotal' => $summary->subtotal,
                'discount_total' => $summary->discount,
                'shipping_total' => $shippingFee,
                'total' => $summary->total + $shippingFee,
                'coupon_id' => $summary->coupon?->id,
                'coupon_code' => $summary->coupon?->code,
                'payment_method' => $method,
                'billing' => $billing,
                'shipping' => $shipping,
                'customer_note' => $note,
                'expires_at' => $method === PaymentMethod::BankTransfer
                    ? now()->addDays((int) setting('payment.bank_transfer_expiry_days', 3))
                    : now()->addMinutes(30),
            ]);
            $order->update(['number' => 'MP-'.((int) setting('orders.number_start', 1001) - 1 + $order->id)]);

            $stock = app(\App\Services\Shop\Stock::class);
            foreach ($summary->lines as $line) {
                $item = $order->items()->create([
                    'purchasable_type' => $line['item']->purchasable_type,
                    'purchasable_id' => $line['item']->purchasable_id,
                    'title' => $line['title'],
                    'unit_price' => $line['unit'],
                    'quantity' => $line['quantity'],
                    'total' => $line['price'],
                ]);
                $stock->reserve($item); // fiziksel üründe stok ayrılır; yetmezse tüm sipariş geri alınır
            }

            $this->carts->clear($cart);

            return $order->load('items');
        });

        event(new \App\Events\OrderPlaced($order));

        return $order;
    }
}

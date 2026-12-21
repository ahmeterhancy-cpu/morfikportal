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

    /** @param array<string, mixed> $billing */
    public function handle(User $user, PaymentMethod $method, array $billing, ?string $note = null): Order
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
            $this->carts->assertPurchasable($line['model']);
        }

        $order = DB::transaction(function () use ($user, $method, $billing, $note, $summary, $cart) {
            $order = Order::create([
                'number' => 'T'.Str::upper(Str::random(12)), // geçici; id'den üretilir
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'subtotal' => $summary->subtotal,
                'discount_total' => $summary->discount,
                'total' => $summary->total,
                'coupon_id' => $summary->coupon?->id,
                'coupon_code' => $summary->coupon?->code,
                'payment_method' => $method,
                'billing' => $billing,
                'customer_note' => $note,
                'expires_at' => $method === PaymentMethod::BankTransfer
                    ? now()->addDays((int) setting('payment.bank_transfer_expiry_days', 3))
                    : now()->addMinutes(30),
            ]);
            $order->update(['number' => 'MP-'.((int) setting('orders.number_start', 1001) - 1 + $order->id)]);

            foreach ($summary->lines as $line) {
                $order->items()->create([
                    'purchasable_type' => $line['item']->purchasable_type,
                    'purchasable_id' => $line['item']->purchasable_id,
                    'title' => $line['title'],
                    'unit_price' => $line['price'],
                    'total' => $line['price'],
                ]);
            }

            $this->carts->clear($cart);

            return $order->load('items');
        });

        event(new \App\Events\OrderPlaced($order));

        return $order;
    }
}

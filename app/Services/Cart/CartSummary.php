<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CourseSession;
use App\Services\Coupons\CouponService;
use Illuminate\Support\Collection;

/** Sepetin fiyatlandırılmış hâli: satırlar, ara toplam, indirim, toplam (hepsi kuruş). */
final class CartSummary
{
    /** @param Collection<int, array{item: \App\Models\CartItem, model: \Illuminate\Database\Eloquent\Model, title: string, price: int}> $lines */
    public function __construct(
        public readonly Collection $lines,
        public readonly int $subtotal,
        public readonly int $discount,
        public readonly int $total,
        public readonly ?Coupon $coupon,
        public readonly ?string $couponError,
    ) {}

    public static function for(?Cart $cart, ?\App\Models\User $user = null): self
    {
        if (! $cart) {
            return new self(collect(), 0, 0, 0, null, null);
        }

        $items = $cart->items()->get();
        $items->load(['purchasable' => fn ($q) => $q->morphWith([CourseSession::class => ['course']])]);

        $lines = $items->map(function ($item) {
            $model = $item->purchasable;
            if (! $model) {
                return null;
            }

            return [
                'item' => $item,
                'model' => $model,
                'title' => $model instanceof CourseSession ? $model->course->title.' — '.tr_date_long($model->starts_at) : ($model->title ?? $model->name),
                'price' => $model instanceof CourseSession ? $model->effectivePrice() : (int) $model->price,
            ];
        })->filter()->values();

        $subtotal = $lines->sum('price');
        $coupon = null;
        $discount = 0;
        $error = null;

        if ($cart->coupon_code) {
            $result = app(CouponService::class)->evaluate($cart->coupon_code, $lines, $user ?? $cart->user);
            $coupon = $result['coupon'];
            $discount = $result['discount'];
            $error = $result['error'];
        }

        return new self($lines, $subtotal, $discount, max(0, $subtotal - $discount), $discount > 0 ? $coupon : null, $error);
    }
}

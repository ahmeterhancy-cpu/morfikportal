<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CourseSession;
use App\Models\Product;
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

        // Üye indirimi: aktif aboneliğin planındaki %, yalnız mağaza ürünleri ve online eğitimlerde; kupon bunun üstüne uygulanır
        $memberPct = \App\Models\SubscriptionPlan::memberDiscountFor($user ?? $cart->user);

        $lines = $items->map(function ($item) use ($memberPct) {
            $model = $item->purchasable;
            if (! $model) {
                return null;
            }

            $list = $model instanceof CourseSession ? $model->effectivePrice() : (int) $model->price;
            $qty = $model instanceof Product && $model->isPhysical() ? max(1, (int) $item->quantity) : 1;
            $eligible = $memberPct > 0 && ($model instanceof Product || ($model instanceof \App\Models\Course && $model->isOnline()));
            $unit = $eligible ? $list - intdiv($list * $memberPct, 100) : $list;

            return [
                'item' => $item,
                'model' => $model,
                'title' => $model instanceof CourseSession ? $model->course->title.' — '.tr_date_long($model->starts_at) : ($model->title ?? $model->name),
                'list_unit' => $list,
                'member_discount' => $eligible ? $memberPct : 0,
                'unit' => $unit,
                'quantity' => $qty,
                'price' => $unit * $qty, // satır toplamı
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

    /** Sepette kargolanacak ürün var mı (teslimat adresi + kargo ücreti gerekir)? */
    public function hasPhysical(): bool
    {
        return $this->lines->contains(fn ($l) => $l['model'] instanceof Product && $l['model']->isPhysical());
    }

    /** Sepette indirilebilir ürün var mı (cayma hakkı onayı gerekir)? */
    public function hasDigital(): bool
    {
        return $this->lines->contains(fn ($l) => $l['model'] instanceof Product && $l['model']->isDigital());
    }
}

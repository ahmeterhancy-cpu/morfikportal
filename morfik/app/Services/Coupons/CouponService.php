<?php

namespace App\Services\Coupons;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\User;
use Illuminate\Support\Collection;

class CouponService
{
    /**
     * Kuponu sepet satırlarına uygular. İndirim yalnız kapsama giren ara toplamdan hesaplanır,
     * asla ondan fazla olamaz; hesap tamamen integer kuruşla yapılır.
     *
     * @param  Collection<int, array{model: \Illuminate\Database\Eloquent\Model, price: int}>  $lines
     * @return array{coupon: ?Coupon, discount: int, error: ?string}
     */
    public function evaluate(string $code, Collection $lines, ?User $user): array
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (! $coupon || ! $coupon->is_active) {
            return $this->fail(__('Kupon kodu geçersiz.'));
        }
        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return $this->fail(__('Bu kupon henüz geçerli değil.'), $coupon);
        }
        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            return $this->fail(__('Kuponun süresi dolmuş.'), $coupon);
        }
        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return $this->fail(__('Kupon kullanım limiti dolmuş.'), $coupon);
        }
        if ($coupon->max_uses_per_user !== null && $user && $coupon->redemptions()->where('user_id', $user->id)->count() >= $coupon->max_uses_per_user) {
            return $this->fail(__('Bu kuponu daha fazla kullanamazsınız.'), $coupon);
        }

        $eligible = $lines->filter(fn ($l) => $this->inScope($coupon, $l['model']))->sum('price');
        if ($eligible <= 0) {
            return $this->fail(__('Kupon sepetinizdeki ürünlere uygulanamıyor.'), $coupon);
        }
        if ($eligible < $coupon->min_amount) {
            return $this->fail(__('Kupon için minimum sepet tutarı: :t', ['t' => money($coupon->min_amount)]), $coupon);
        }

        $discount = $coupon->type === CouponType::Percent
            ? intdiv($eligible * min(100, $coupon->value), 100)
            : min($coupon->value, $eligible);

        return ['coupon' => $coupon, 'discount' => $discount, 'error' => null];
    }

    private function inScope(Coupon $coupon, $model): bool
    {
        if ($coupon->scope === CouponScope::All) {
            return true;
        }

        $course = $model instanceof CourseSession ? $model->course : ($model instanceof Course ? $model : null);
        if (! $course) {
            return false; // danışmanlık ve abonelik, kurs/kategori kapsamlı kuponlara girmez
        }
        $ids = array_map('intval', $coupon->scope_ids ?? []);

        return $coupon->scope === CouponScope::Course
            ? in_array($course->id, $ids, true)
            : in_array((int) $course->category_id, $ids, true);
    }

    private function fail(string $message, ?Coupon $coupon = null): array
    {
        return ['coupon' => $coupon, 'discount' => 0, 'error' => $message];
    }
}

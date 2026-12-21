<?php

namespace App\Services\Cart;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\EventSessionStatus;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Sepet: oturum açmamış ziyaretçi için `mp_cart` çerezindeki token, üye için user_id ile.
 * Her ürün adedi 1'dir (kurs, bilet, paket, plan).
 */
class CartManager
{
    public const COOKIE = 'mp_cart';

    /** type takma adı → model */
    public const TYPES = [
        'course' => Course::class,
        'course_session' => CourseSession::class,
        'consulting_package' => ConsultingPackage::class,
        'subscription_plan' => SubscriptionPlan::class,
    ];

    public function current(bool $create = false): ?Cart
    {
        $user = auth()->user();
        $token = request()->cookie(self::COOKIE);

        $cart = $user
            ? Cart::where('user_id', $user->id)->first()
            : ($token ? Cart::where('token', $token)->whereNull('user_id')->first() : null);

        if (! $cart && $create) {
            $cart = Cart::create(['user_id' => $user?->id, 'token' => (string) Str::uuid()]);
            if (! $user) {
                cookie()->queue(cookie(self::COOKIE, $cart->token, 60 * 24 * 30));
            }
        }

        return $cart;
    }

    public function count(): int
    {
        return $this->current()?->items()->count() ?? 0;
    }

    /** @throws InvalidArgumentException kullanıcıya gösterilecek mesajla */
    public function add(string $type, int $id): CartItem
    {
        $item = $this->resolve($type, $id);
        $this->assertPurchasable($item);

        $cart = $this->current(create: true);

        return CartItem::firstOrCreate(['cart_id' => $cart->id, 'purchasable_type' => $type, 'purchasable_id' => $id], ['quantity' => 1]);
    }

    public function remove(int $itemId): void
    {
        $this->current()?->items()->whereKey($itemId)->delete();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_code' => null]);
    }

    /** Ziyaretçi sepetini girişte/kayıtta üyeye taşır. */
    public function mergeGuestCartInto(User $user, ?string $token): void
    {
        if (! $token || ! ($guest = Cart::where('token', $token)->whereNull('user_id')->first())) {
            return;
        }

        $mine = Cart::firstOrCreate(['user_id' => $user->id], ['token' => (string) Str::uuid()]);
        foreach ($guest->items as $item) {
            CartItem::firstOrCreate(['cart_id' => $mine->id, 'purchasable_type' => $item->purchasable_type, 'purchasable_id' => $item->purchasable_id], ['quantity' => 1]);
        }
        if ($guest->coupon_code && ! $mine->coupon_code) {
            $mine->update(['coupon_code' => $guest->coupon_code]);
        }
        $guest->delete();
    }

    public function resolve(string $type, int $id): Model
    {
        $class = self::TYPES[$type] ?? throw new InvalidArgumentException(__('Geçersiz ürün.'));

        return $class::find($id) ?? throw new InvalidArgumentException(__('Ürün bulunamadı.'));
    }

    /** Satın alınabilirlik kuralları; ödeme anında da yeniden çağrılır. */
    public function assertPurchasable(Model $item): void
    {
        $user = auth()->user();

        match (true) {
            $item instanceof Course => $this->checkCourse($item, $user),
            $item instanceof CourseSession => $this->checkSession($item),
            $item instanceof ConsultingPackage => ($item->is_active && feature('appointments')) || throw new InvalidArgumentException(__('Bu paket şu an satışta değil.')),
            $item instanceof SubscriptionPlan => ($item->is_active && feature('membership_page')) || throw new InvalidArgumentException(__('Bu plan şu an satışta değil.')),
            default => throw new InvalidArgumentException(__('Geçersiz ürün.')),
        };
    }

    private function checkCourse(Course $course, ?User $user): void
    {
        if ($course->status !== CourseStatus::Published || $course->type !== CourseType::Online) {
            throw new InvalidArgumentException(__('Bu eğitim şu an satışta değil.'));
        }
        if ($user && $user->enrollments()->where('course_id', $course->id)->where('status', 'active')->exists()) {
            throw new InvalidArgumentException(__('Bu eğitime zaten sahipsiniz.'));
        }
    }

    private function checkSession(CourseSession $session): void
    {
        $session->loadMissing('course');
        if ($session->status !== EventSessionStatus::Scheduled || $session->starts_at->isPast() || $session->course->status !== CourseStatus::Published) {
            throw new InvalidArgumentException(__('Bu etkinlik oturumu satışta değil.'));
        }
        $user = auth()->user();
        if (feature('event_capacity') && app(\App\Services\Events\WaitlistService::class)->sellableFor($session, $user) === 0) {
            throw new InvalidArgumentException(__('Bu oturumun kontenjanı doldu.'));
        }
        if ($user && $session->tickets()->where('user_id', $user->id)->where('status', '!=', 'cancelled')->exists()) {
            throw new InvalidArgumentException(__('Bu oturum için zaten biletiniz var.'));
        }
    }
}

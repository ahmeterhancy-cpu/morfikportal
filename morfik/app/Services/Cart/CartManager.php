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
use App\Models\Product;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Sepet: oturum açmamış ziyaretçi için `mp_cart` çerezindeki token, üye için user_id ile.
 * Her ürün adedi 1'dir (kurs, bilet, paket, plan, dijital ürün); yalnız fiziksel ürün adetli satılır.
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
        'product' => Product::class,
    ];

    public const MAX_QUANTITY = 10;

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

        $line = CartItem::firstOrCreate(['cart_id' => $cart->id, 'purchasable_type' => $type, 'purchasable_id' => $id], ['quantity' => 1]);
        // Fiziksel ürün yeniden eklenirse adet artar (stok sınırına kadar)
        if (! $line->wasRecentlyCreated && $item instanceof Product && $item->isPhysical()) {
            $this->setQuantity($line->id, $line->quantity + 1);
        }

        return $line;
    }

    /** Yalnız fiziksel ürün satırının adedi değişir. @throws InvalidArgumentException */
    public function setQuantity(int $itemId, int $quantity): void
    {
        $line = $this->current()?->items()->whereKey($itemId)->with('purchasable')->first();
        if (! $line || ! ($line->purchasable instanceof Product) || ! $line->purchasable->isPhysical()) {
            throw new InvalidArgumentException(__('Bu ürünün adedi değiştirilemez.'));
        }
        $quantity = max(1, min(self::MAX_QUANTITY, $quantity));
        if ($quantity > (int) $line->purchasable->stock) {
            throw new InvalidArgumentException(__('Stokta en fazla :n adet var.', ['n' => (int) $line->purchasable->stock]));
        }
        $line->update(['quantity' => $quantity]);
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
            CartItem::firstOrCreate(['cart_id' => $mine->id, 'purchasable_type' => $item->purchasable_type, 'purchasable_id' => $item->purchasable_id], ['quantity' => max(1, (int) $item->quantity)]);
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
    public function assertPurchasable(Model $item, int $quantity = 1): void
    {
        $user = auth()->user();

        match (true) {
            $item instanceof Product => $this->checkProduct($item, $user, $quantity),
            $item instanceof Course => $this->checkCourse($item, $user),
            $item instanceof CourseSession => $this->checkSession($item),
            $item instanceof ConsultingPackage => ($item->is_active && feature('appointments')) || throw new InvalidArgumentException(__('Bu paket şu an satışta değil.')),
            $item instanceof SubscriptionPlan => ($item->is_active && feature('membership_page')) || throw new InvalidArgumentException(__('Bu plan şu an satışta değil.')),
            default => throw new InvalidArgumentException(__('Geçersiz ürün.')),
        };
    }

    private function checkProduct(Product $product, ?User $user, int $quantity): void
    {
        if (! feature('shop') || ! $product->is_published || $product->price <= 0) {
            throw new InvalidArgumentException(__('Bu ürün şu an satışta değil.'));
        }
        if ($product->isDigital()) {
            if (blank($product->file_path)) {
                throw new InvalidArgumentException(__('Bu ürün şu an satışta değil.'));
            }
            if ($product->ownedBy($user)) {
                throw new InvalidArgumentException(__('Bu ürüne zaten sahipsiniz; panelinizden indirebilirsiniz.'));
            }

            return;
        }
        if ((int) $product->stock < max(1, $quantity)) {
            throw new InvalidArgumentException((int) $product->stock > 0
                ? __(':t için stokta :n adet kaldı.', ['t' => $product->title, 'n' => (int) $product->stock])
                : __(':t tükendi.', ['t' => $product->title]));
        }
    }

    private function checkCourse(Course $course, ?User $user): void
    {
        if ($course->type === CourseType::Hybrid) {
            // Hibrit eğitim oturum üzerinden alınır: bilet + online erişim birlikte verilir
            throw new InvalidArgumentException(__('Bu eğitim için bir tarih (oturum) seçin.'));
        }
        if ($course->status !== CourseStatus::Published || $course->type !== CourseType::Online || ! $course->isPubliclyVisible()) {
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

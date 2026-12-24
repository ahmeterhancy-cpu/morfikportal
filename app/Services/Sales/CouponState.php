<?php

namespace App\Services\Sales;

use App\Models\Coupon;

/** Kuponun yönetimde gösterilen durumu (kullanım kuralı CouponService'te; burada yalnız etiket). */
class CouponState
{
    public const ACTIVE = 'aktif';

    public const SCHEDULED = 'planli';

    public const EXPIRED = 'suresi-dolan';

    public const EXHAUSTED = 'tukenen';

    public const INACTIVE = 'pasif';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [self::ACTIVE => __('Aktif'), self::SCHEDULED => __('Planlı'), self::EXPIRED => __('Süresi dolan'), self::EXHAUSTED => __('Tükenen'), self::INACTIVE => __('Pasif')];
    }

    public static function tone(string $state): string
    {
        return match ($state) {
            self::ACTIVE => 'success',
            self::SCHEDULED => 'brand',
            self::EXPIRED, self::EXHAUSTED => 'warning',
            default => 'neutral',
        };
    }

    public static function of(Coupon $c): string
    {
        return match (true) {
            ! $c->is_active => self::INACTIVE,
            $c->expires_at && $c->expires_at->isPast() => self::EXPIRED,
            $c->max_uses && $c->used_count >= $c->max_uses => self::EXHAUSTED,
            $c->starts_at && $c->starts_at->isFuture() => self::SCHEDULED,
            default => self::ACTIVE,
        };
    }
}

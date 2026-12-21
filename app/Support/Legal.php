<?php

namespace App\Support;

use App\Enums\PageStatus;
use App\Models\Page;
use Throwable;

/**
 * Yasal metin kilidi: gerekli metinler yayımlanana kadar kayıt ve ödeme kapalı (docs/05 › Yasal).
 */
final class Legal
{
    /** Kayıt için yayımlanmış olması gereken metinler. */
    public const REGISTRATION = ['kvkk', 'gizlilik'];

    /** Ödeme için ek olarak gerekenler. */
    public const CHECKOUT = ['mesafeli-satis', 'on-bilgilendirme', 'iade'];

    public static function published(string $slug): bool
    {
        try {
            return Page::where('slug', $slug)->where('status', PageStatus::Published->value)->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public static function version(string $slug): int
    {
        try {
            return (int) Page::where('slug', $slug)->value('version');
        } catch (Throwable) {
            return 0;
        }
    }

    public static function registrationOpen(): bool
    {
        return collect(self::REGISTRATION)->every(fn ($slug) => self::published($slug));
    }

    public static function checkoutOpen(): bool
    {
        return self::registrationOpen() && collect(self::CHECKOUT)->every(fn ($slug) => self::published($slug));
    }
}

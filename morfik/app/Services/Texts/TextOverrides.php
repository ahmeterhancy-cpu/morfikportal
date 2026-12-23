<?php

namespace App\Services\Texts;

use App\Models\TextOverride;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Yöneticinin değiştirdiği metinler (anahtar → yeni metin); kalıcı önbellekte tutulur. */
final class TextOverrides
{
    private const CACHE_KEY = 'text_overrides.v1';

    /** @var array<string, string>|null */
    private static ?array $memo = null;

    /** @return array<string, string> */
    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        try {
            return self::$memo = Cache::rememberForever(self::CACHE_KEY, fn () => Schema::hasTable('text_overrides')
                ? TextOverride::query()->pluck('value', 'key')->all()
                : []);
        } catch (Throwable) {
            // Kurulum/migration sırasında veritabanı hazır olmayabilir: varsayılan metinlerle devam
            return self::$memo = [];
        }
    }

    public static function flush(): void
    {
        self::$memo = null;
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            //
        }
        app('translator')->setLoaded([]);
    }
}

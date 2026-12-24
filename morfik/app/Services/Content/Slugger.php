<?php

namespace App\Services\Content;

use Illuminate\Support\Str;

/** Türkçe karakterli başlıktan benzersiz ASCII adres. */
final class Slugger
{
    /** @param  class-string<\Illuminate\Database\Eloquent\Model>  $model */
    public static function unique(string $model, string $text, ?int $ignoreId = null, string $fallback = 'sayfa', array $reserved = []): string
    {
        $base = Str::slug($text, '-', 'tr') ?: $fallback;
        $slug = $base;
        for ($i = 2; in_array($slug, $reserved, true) || $model::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}

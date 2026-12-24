<?php

namespace App\Services\Imports;

use App\Support\Money;
use Illuminate\Support\Str;

/** Hücre değerlerini çözen yardımcılar (Türkçe/İngilizce eşanlamlılar). */
final class ImportValue
{
    /** "Kurs Başlığı (zorunlu)" → "kurs_basligi" */
    public static function key(string $text): string
    {
        $text = preg_replace('/\([^)]*\)|\*/u', ' ', $text) ?? $text;
        $text = strtolower(Str::ascii(trim($text), 'tr'));

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', $text), '_');
    }

    /** evet/hayır → bool; tanınmazsa null. Boş = hayır. */
    public static function bool(string $raw): ?bool
    {
        $k = self::key($raw);

        return match (true) {
            in_array($k, ['evet', 'e', '1', 'yes', 'y', 'true', 'x', 'var', 'acik'], true) => true,
            in_array($k, ['', 'hayir', 'h', '0', 'no', 'n', 'false', 'yok', 'kapali'], true) => false,
            default => null,
        };
    }

    /** "1.499", "1.499,50", "₺1499", "1499.50" → kuruş; geçersizse null. */
    public static function money(string $raw): ?int
    {
        $raw = trim(str_replace(['₺', 'TL', 'tl', 'TRY', ' ', "\u{00A0}"], '', $raw));
        if ($raw === '' || ! preg_match('/^\d[\d.,]*$/', $raw)) {
            return null;
        }
        if (preg_match('/^\d+\.\d{1,2}$/', $raw)) {
            $raw = str_replace('.', ',', $raw); // nokta ondalık (Excel İngilizce)
        }

        return Money::parse($raw);
    }

    /** @param  array<string, list<string>>  $aliases  değer => eşanlamlılar */
    public static function choice(string $raw, array $aliases): ?string
    {
        $k = self::key($raw);
        foreach ($aliases as $value => $words) {
            if ($k === self::key((string) $value) || in_array($k, array_map(self::key(...), $words), true)) {
                return (string) $value;
            }
        }

        return null;
    }

    /** "a, b|c" → ["a","b","c"] */
    public static function list(string $raw): array
    {
        return array_values(array_unique(array_filter(preg_split('/[\s,;|]+/u', trim($raw)) ?: [], fn ($v) => $v !== '')));
    }

    /** CSV dışa aktarımda formül enjeksiyonunu önler. */
    public static function safeCell(?string $value): string
    {
        $value = (string) $value;

        $risky = $value !== '' && (in_array($value[0], ['=', '@', "\t", "\r"], true)
            || (in_array($value[0], ['+', '-'], true) && ! preg_match('/^[+-][\d\s().,-]*$/', $value)));

        return $risky ? "'".$value : $value;
    }
}

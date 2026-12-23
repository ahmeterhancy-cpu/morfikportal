<?php

namespace App\Support;

/**
 * Para: veritabanında kuruş (int). Ekranda "₺39.995" (kuruş yoksa gösterilmez)
 * veya "₺39.995,50". Hesaplar yalnızca integer kuruşla yapılır.
 */
final class Money
{
    public static function format(?int $kurus, bool $symbol = true): string
    {
        $kurus ??= 0;
        $negative = $kurus < 0;
        $abs = abs($kurus);
        $lira = intdiv($abs, 100);
        $cents = $abs % 100;

        $text = number_format($lira, 0, ',', '.');
        if ($cents !== 0) {
            $text .= ','.str_pad((string) $cents, 2, '0', STR_PAD_LEFT);
        }

        return ($negative ? '−' : '').($symbol ? '₺' : '').$text;
    }

    /** "₺39.995" / "39.995,50" / "60000" → kuruş */
    public static function parse(string $text): int
    {
        $clean = preg_replace('/[^\d,]/', '', $text) ?? '';
        [$lira, $cents] = array_pad(explode(',', $clean, 2), 2, '0');

        return ((int) $lira) * 100 + (int) str_pad(substr($cents, 0, 2), 2, '0');
    }

    /** Ödeme sağlayıcısı için iki ondalıklı string: 6000000 → "60000.00" */
    public static function decimal(int $kurus): string
    {
        return intdiv($kurus, 100).'.'.str_pad((string) ($kurus % 100), 2, '0', STR_PAD_LEFT);
    }
}

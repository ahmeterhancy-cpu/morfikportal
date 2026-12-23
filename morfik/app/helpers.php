<?php

use App\Support\Money;
use App\Support\Settings;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('money')) {
    function money(?int $kurus): string
    {
        return Money::format($kurus);
    }
}

if (! function_exists('tr_date')) {
    /** 26.10.2026 */
    function tr_date(mixed $date): string
    {
        return $date ? \Illuminate\Support\Carbon::parse($date)->format('d.m.Y') : '';
    }
}

if (! function_exists('tr_date_long')) {
    /** "5 Kasım 2026" veya aralık: "5–8 Kasım 2026" */
    function tr_date_long(mixed $start, mixed $end = null): string
    {
        if (! $start) {
            return '';
        }
        $s = \Illuminate\Support\Carbon::parse($start)->locale('tr');
        if (! $end) {
            return $s->translatedFormat('j F Y');
        }
        $e = \Illuminate\Support\Carbon::parse($end)->locale('tr');
        if ($s->isSameDay($e)) {
            return $s->translatedFormat('j F Y');
        }
        if ($s->isSameMonth($e)) {
            return $s->format('j').'–'.$e->translatedFormat('j F Y');
        }
        if ($s->isSameYear($e)) {
            return $s->translatedFormat('j F').' – '.$e->translatedFormat('j F Y');
        }

        return $s->translatedFormat('j F Y').' – '.$e->translatedFormat('j F Y');
    }
}

if (! function_exists('wa_link')) {
    /** "0530 834 10 05" → https://wa.me/905308341005 */
    function wa_link(?string $phone, ?string $text = null): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '9'.$digits;
        } elseif (! str_starts_with($digits, '90')) {
            $digits = '90'.$digits;
        }

        return 'https://wa.me/'.$digits.($text ? '?text='.rawurlencode($text) : '');
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last, 'UTF-8');
    }
}

if (! function_exists('site_link')) {
    /**
     * Yönetimden girilen bağlantı: "/egitimler" gibi site içi yollar sitenin adresiyle tamamlanır
     * (site alt klasörde çalışsa da doğru yere gider); tam adresler olduğu gibi kalır.
     */
    function site_link(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        return str_starts_with($url, '/') && ! str_starts_with($url, '//') ? url($url) : $url;
    }
}

if (! function_exists('feature')) {
    /**
     * Modül açık mı: certificates | appointments | event_capacity | membership_page.
     * Yönetim › Ayarlar'daki 'features.*' ayarı varsa config/morfik.php değerini ezer.
     */
    function feature(string $name): bool
    {
        $override = setting('features.'.$name);

        return $override !== null ? (bool) $override : (bool) config('morfik.features.'.$name, false);
    }
}

if (! function_exists('consent')) {
    /** Çerez onayı verildi mi: analytics | marketing (mp_consent çerezi). */
    function consent(string $type): bool
    {
        $raw = request()->cookie('mp_consent');
        $data = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($data) && (bool) ($data[$type === 'analytics' ? 'a' : 'm'] ?? false);
    }
}

if (! function_exists('upload_url')) {
    /** public/uploads altındaki dosyanın adresi. */
    function upload_url(?string $path): ?string
    {
        return $path ? asset('uploads/'.ltrim($path, '/')) : null;
    }
}

if (! function_exists('seed_image')) {
    /** Site görseli (public/uploads/seed/<ad>.jpg); dosya yoksa null. */
    function seed_image(string $name): ?string
    {
        return is_file(public_path('uploads/seed/'.$name.'.jpg')) ? asset('uploads/seed/'.$name.'.jpg') : null;
    }
}

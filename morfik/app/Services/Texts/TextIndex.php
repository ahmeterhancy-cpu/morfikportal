<?php

namespace App\Services\Texts;

use Symfony\Component\Finder\Finder;

/**
 * Koddaki düzenlenebilir metinlerin dizini (lang/site-texts.json).
 * `php artisan morfik:texts-scan` üretir; Yönetim › Site Metinleri listeyi buradan okur.
 * Yönetim paneli ekranları (resources/views/admin, livewire/admin, Admin controller'ları) dahil değildir.
 */
final class TextIndex
{
    /** Taranan yerler → ekranda gösterilen bölüm adı (ilk eşleşen kazanır). */
    public const AREAS = [
        'resources/views/site/' => 'Site sayfaları',
        'resources/views/components/site/' => 'Üst menü ve alt bilgi',
        'resources/views/components/layouts/' => 'Üst menü ve alt bilgi',
        'resources/views/partials/' => 'Üst menü ve alt bilgi',
        'resources/views/components/home/' => 'Site sayfaları',
        'resources/views/components/course/' => 'Site sayfaları',
        'resources/views/components/content/' => 'Site sayfaları',
        'resources/views/checkout/' => 'Sepet ve ödeme',
        'resources/views/components/cart/' => 'Sepet ve ödeme',
        'resources/views/components/sales/' => 'Sepet ve ödeme',
        'resources/views/auth/' => 'Giriş ve kayıt',
        'resources/views/panel/' => 'Öğrenci paneli',
        'resources/views/livewire/panel/' => 'Öğrenci paneli',
        'resources/views/components/panel/' => 'Öğrenci paneli',
        'resources/views/components/learning/' => 'Öğrenci paneli',
        'resources/views/certificates/' => 'Sertifika ve bilet',
        'resources/views/components/certificate/' => 'Sertifika ve bilet',
        'resources/views/errors/' => 'Hata sayfaları',
        'resources/views/components/ui/' => 'Ortak öğeler',
        'resources/views/mail/' => 'E-posta',
        'app/' => 'Sistem mesajları',
    ];

    private const EXCLUDE = [
        'resources/views/admin/', 'resources/views/livewire/admin/', 'resources/views/dev/', 'resources/views/components/layouts/admin.blade.php',
        'app/Http/Controllers/Admin/', 'app/Livewire/Admin/', 'app/Http/Requests/Admin/', 'app/Console/', 'app/Services/Texts/',
    ];

    public static function path(): string
    {
        return lang_path('site-texts.json');
    }

    /**
     * @return list<array{key: string, area: string, files: list<string>}>
     */
    public static function load(): array
    {
        $file = self::path();

        return is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
    }

    /**
     * Kodu tarar: __('…'), __("…"), trans('…'), @lang('…') ilk argümanı düz metin olan çağrılar.
     *
     * @return list<array{key: string, area: string, files: list<string>}>
     */
    public static function scan(): array
    {
        $base = str_replace('\\', '/', base_path()).'/';
        $found = [];

        $finder = (new Finder)->files()->in([resource_path('views'), app_path()])->name(['*.php']);
        foreach ($finder as $file) {
            $rel = substr(str_replace('\\', '/', $file->getRealPath()), strlen($base));
            if (self::excluded($rel)) {
                continue;
            }
            foreach (self::extract((string) file_get_contents($file->getRealPath())) as $key) {
                $found[$key]['files'][$rel] = true;
                $found[$key]['area'] ??= self::area($rel);
            }
        }

        ksort($found, SORT_STRING);

        return collect($found)->map(fn ($v, $k) => [
            'key' => (string) $k,
            'area' => $v['area'],
            'files' => array_keys($v['files']),
        ])->values()->all();
    }

    /** @return list<string> */
    public static function extract(string $source): array
    {
        preg_match_all('/(?:\b__|\btrans|@lang)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\$]|\\\\.)*)")\s*[,)]/u', $source, $m, PREG_SET_ORDER);

        $keys = [];
        foreach ($m as $match) {
            $raw = ($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '');
            $key = ($match[1] ?? '') !== '' ? str_replace(["\\'", '\\\\'], ["'", '\\'], $raw) : stripcslashes($raw);
            if (trim($key) !== '' && ! preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)+$/', $key)) {
                $keys[] = $key; // grup anahtarları (validation.required gibi) hariç
            }
        }

        return $keys;
    }

    private static function excluded(string $rel): bool
    {
        foreach (self::EXCLUDE as $prefix) {
            if (str_starts_with($rel, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private static function area(string $rel): string
    {
        foreach (self::AREAS as $prefix => $area) {
            if (str_starts_with($rel, $prefix)) {
                return $area;
            }
        }

        return 'Diğer';
    }
}

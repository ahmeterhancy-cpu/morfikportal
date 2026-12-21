<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Admin panelinden düzenlenebilen ayarlar. Anahtar biçimi "grup.anahtar"
 * (ör. "contact.phone"). Veritabanında yoksa config('morfik.defaults')
 * kullanılır; veritabanı erişilemezse (ilk kurulum, hata sayfası) yine
 * varsayılana düşer.
 */
class Settings
{
    private const CACHE_KEY = 'settings.all';

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (Arr::has($all, $key)) {
            return Arr::get($all, $key);
        }

        return Arr::get(config('morfik.defaults', []), $key, $default);
    }

    public function set(string $key, mixed $value): void
    {
        [$group, $name] = array_pad(explode('.', $key, 2), 2, null);

        Setting::updateOrCreate(['group' => $group, 'key' => $name], ['value' => $value]);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            return $this->loaded = Cache::rememberForever(self::CACHE_KEY, function () {
                $out = [];
                foreach (Setting::query()->get(['group', 'key', 'value']) as $row) {
                    $out[$row->group][$row->key] = $row->value;
                }

                return $out;
            });
        } catch (Throwable) {
            return $this->loaded = [];
        }
    }

    public function flush(): void
    {
        $this->loaded = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            //
        }
    }
}

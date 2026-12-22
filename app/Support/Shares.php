<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Formdaki sistem/yönetici/eğitmen pay oranlarını okur: ya üçü de boş (varsayılan) ya toplam 100. */
class Shares
{
    public const RULES = [
        'share_system_pct' => ['nullable', 'integer', 'between:0,100'],
        'share_manager_pct' => ['nullable', 'integer', 'between:0,100'],
        'share_instructor_pct' => ['nullable', 'integer', 'between:0,100'],
    ];

    /** @return array{share_system_pct:?int,share_manager_pct:?int,share_instructor_pct:?int} */
    public static function fromRequest(Request $request, string $prefix = ''): array
    {
        $keys = ['share_system_pct', 'share_manager_pct', 'share_instructor_pct'];
        $vals = [];
        foreach ($keys as $k) {
            $raw = $request->input($prefix.$k);
            $vals[$k] = ($raw === null || $raw === '') ? null : (int) $raw;
        }
        $filled = count(array_filter($vals, fn ($v) => $v !== null));
        if ($filled === 0) {
            return $vals;
        }
        if ($filled !== 3 || array_sum($vals) !== 100) {
            throw ValidationException::withMessages([$prefix.'share_instructor_pct' => __('Pay oranlarının üçünü de doldurun ve toplamı 100 olsun (ya da üçünü de boş bırakıp varsayılanı kullanın).')]);
        }

        return $vals;
    }
}

<?php

namespace App\Http\Requests\Admin\Content;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** Site ve içerik formları: yalnız yönetici. */
abstract class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('yonetici');
    }

    /** datetime-local girişi → uygulama saat diliminde Carbon (boşsa null). */
    protected function dateOrNull(?string $value): ?Carbon
    {
        return filled($value) ? Carbon::parse($value, config('app.timezone')) : null;
    }

    /** Göreli (/…) veya http(s) bağlantı. */
    public static function linkRule(): array
    {
        return ['nullable', 'string', 'max:255', 'regex:#^(https?://|/(?!/))#i'];
    }
}

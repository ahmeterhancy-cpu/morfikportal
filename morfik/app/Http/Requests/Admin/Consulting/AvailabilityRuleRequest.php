<?php

namespace App\Http\Requests\Admin\Consulting;

use Illuminate\Foundation\Http\FormRequest;

/** Haftalık müsaitlik kuralı ekleme/güncelleme. Yetki (kendi/yönetici) denetleyicide. */
class AvailabilityRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasAnyRole(['yonetici', 'egitmen']);
    }

    public function rules(): array
    {
        return [
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_minutes' => ['required', 'integer', 'between:15,240'],
            'buffer_minutes' => ['nullable', 'integer', 'between:0,120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['start_time' => __('başlangıç'), 'end_time' => __('bitiş'), 'slot_minutes' => __('adım'), 'buffer_minutes' => __('ara')];
    }

    /** @return array<string, mixed> */
    public function ruleData(): array
    {
        $v = $this->validated();

        return [
            'weekday' => (int) $v['weekday'], 'start_time' => $v['start_time'], 'end_time' => $v['end_time'],
            'slot_minutes' => (int) $v['slot_minutes'], 'buffer_minutes' => (int) ($v['buffer_minutes'] ?? 0),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ];
    }
}

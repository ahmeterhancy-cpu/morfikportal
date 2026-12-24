<?php

namespace App\Http\Requests\Admin\Consulting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage', $this->route('appointment'));
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'minutes' => ['nullable', 'integer', 'between:15,480'],
        ];
    }

    public function attributes(): array
    {
        return ['date' => __('tarih'), 'time' => __('saat'), 'minutes' => __('süre')];
    }

    public function start(): Carbon
    {
        return Carbon::parse($this->validated('date').' '.$this->validated('time'));
    }
}

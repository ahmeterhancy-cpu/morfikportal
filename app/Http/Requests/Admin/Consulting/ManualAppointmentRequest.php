<?php

namespace App\Http\Requests\Admin\Consulting;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** Yönetimden elle randevu. Eğitmen yalnız kendisi için randevu açar. */
class ManualAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Appointment::class);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->user()?->hasRole('yonetici')) {
            $this->merge(['instructor_id' => $this->user()?->id]);
        }
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'instructor_id' => ['required', 'integer', 'exists:users,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'minutes' => ['required', 'integer', 'between:15,480'],
            'credit_id' => ['nullable', 'integer'],
            'mode' => ['required', 'in:online,in_person'],
            'location' => ['nullable', 'required_if:mode,in_person', 'string', 'max:60'],
            'meeting_url' => ['nullable', 'url:http,https', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['user_id' => __('öğrenci'), 'instructor_id' => __('eğitmen'), 'date' => __('tarih'), 'time' => __('saat'), 'minutes' => __('süre'), 'location' => __('şehir'), 'meeting_url' => __('görüşme bağlantısı')];
    }

    public function start(): Carbon
    {
        return Carbon::parse($this->validated('date').' '.$this->validated('time'));
    }
}

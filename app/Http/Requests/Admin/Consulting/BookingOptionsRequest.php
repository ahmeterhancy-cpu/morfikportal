<?php

namespace App\Http\Requests\Admin\Consulting;

use Illuminate\Foundation\Http\FormRequest;

/** Randevu alma kuralları (yalnız yönetici). */
class BookingOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('yonetici');
    }

    public function rules(): array
    {
        return [
            'min_lead_hours' => ['required', 'integer', 'between:0,168'],
            'max_days_ahead' => ['required', 'integer', 'between:1,365'],
            'cancel_hours' => ['required', 'integer', 'between:0,168'],
            'student_reschedule_limit' => ['required', 'integer', 'between:0,10'],
            'reminder_hours' => ['required', 'integer', 'between:1,168'],
        ];
    }

    public function attributes(): array
    {
        return [
            'min_lead_hours' => __('en erken randevu'), 'max_days_ahead' => __('en ileri tarih'), 'cancel_hours' => __('iptal/erteleme süresi'),
            'student_reschedule_limit' => __('erteleme hakkı'), 'reminder_hours' => __('hatırlatma'),
        ];
    }
}

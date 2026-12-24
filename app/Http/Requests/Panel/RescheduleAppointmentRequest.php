<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('change', $this->route('appointment'));
    }

    public function rules(): array
    {
        return ['start' => ['required', 'date_format:Y-m-d H:i']];
    }

    public function attributes(): array
    {
        return ['start' => __('saat')];
    }

    public function start(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', $this->validated('start'))->seconds(0);
    }
}

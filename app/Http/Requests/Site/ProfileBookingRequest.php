<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** Eğitmen profilinden randevu: hak, başlangıç ve (paket şehirliyse) görüşme şekli. Sahiplik eylemde denetlenir. */
class ProfileBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'credit' => ['required', 'integer'],
            'start' => ['required', 'date_format:Y-m-d H:i'],
            'mode' => ['nullable', 'in:online,in_person'],
            'location' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return ['start.required' => __('Lütfen gün ve saat seçin.')];
    }

    public function start(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', (string) $this->validated('start'), config('app.timezone'));
    }
}

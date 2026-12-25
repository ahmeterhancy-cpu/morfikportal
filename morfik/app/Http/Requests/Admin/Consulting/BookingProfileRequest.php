<?php

namespace App\Http\Requests\Admin\Consulting;

use Illuminate\Foundation\Http\FormRequest;

/** Eğitmen profilinde "Randevu al" bölümü aç/kapa. Eğitmen yalnız kendi profilini, yönetici herkesinkini değiştirir. */
class BookingProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasAnyRole(['yonetici', 'egitmen']);
    }

    public function rules(): array
    {
        return [
            'instructor_id' => ['nullable', 'integer'],
            'accepts_bookings' => ['nullable', 'boolean'],
        ];
    }

    /** Değiştirilecek eğitmenin kimliği (eğitmen için her zaman kendisi). */
    public function instructorId(): int
    {
        $user = $this->user();

        return $user->hasRole('yonetici') ? (int) ($this->validated('instructor_id') ?: $user->id) : $user->id;
    }
}

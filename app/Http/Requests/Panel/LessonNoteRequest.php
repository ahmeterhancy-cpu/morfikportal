<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

/** Ders notu. Yetki denetleyicide (kurs erişimi / not sahipliği). */
class LessonNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
            'position_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ];
    }

    public function attributes(): array
    {
        return ['body' => 'not', 'position_seconds' => 'video anı'];
    }
}

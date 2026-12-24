<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Sürükle-bırak sonrası tam müfredat sırası: sections = [{id, lessons: [id, ...]}, ...]. */
class CurriculumOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('update', $this->route('course'));
    }

    public function rules(): array
    {
        return [
            'sections' => ['required', 'array', 'max:500'],
            'sections.*.id' => ['required', 'integer', 'distinct'],
            'sections.*.lessons' => ['present', 'array', 'max:1000'],
            'sections.*.lessons.*' => ['integer'],
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Enums\CourseBulkAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseBulkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // kayıt bazlı yetki ApplyCourseBulkAction içinde Policy ile
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::enum(CourseBulkAction::class)],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return ['ids.required' => __('Önce listeden kayıt seçin.'), 'action.required' => __('Bir işlem seçin.')];
    }

    public function attributes(): array
    {
        return ['action' => 'işlem', 'ids' => 'seçim'];
    }
}

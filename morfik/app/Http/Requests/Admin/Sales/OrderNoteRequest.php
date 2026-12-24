<?php

namespace App\Http\Requests\Admin\Sales;

use Illuminate\Foundation\Http\FormRequest;

class OrderNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('yonetici');
    }

    public function rules(): array
    {
        return ['admin_note' => ['nullable', 'string', 'max:2000']];
    }

    public function attributes(): array
    {
        return ['admin_note' => 'yönetici notu'];
    }
}

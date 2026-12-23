<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'kvkk' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'ad soyad', 'email' => 'e-posta', 'phone' => 'telefon', 'subject' => 'konu', 'message' => 'mesaj', 'kvkk' => 'KVKK onayı'];
    }
}

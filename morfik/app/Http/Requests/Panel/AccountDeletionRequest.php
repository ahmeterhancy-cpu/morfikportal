<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class AccountDeletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'current_password'],
            'reason' => ['nullable', 'string', 'max:500'],
            'confirm' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return ['password' => 'parola', 'reason' => 'neden', 'confirm' => 'onay'];
    }
}

<?php

namespace App\Http\Requests\Admin\Sales;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionGrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('yonetici');
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'exists:users,email'],
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'gun' => ['nullable', 'integer', 'between:1,3650'],
        ];
    }

    public function messages(): array
    {
        return ['email.exists' => __('Bu e-posta ile kayıtlı kullanıcı yok.')];
    }

    public function attributes(): array
    {
        return ['email' => 'e-posta', 'subscription_plan_id' => 'plan', 'gun' => 'gün'];
    }
}

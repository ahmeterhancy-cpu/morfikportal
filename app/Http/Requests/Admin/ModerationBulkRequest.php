<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Yorum/soru toplu işlemi. Silme yalnız yönetici; kapsam (eğitmen) denetleyicide uygulanır. */
class ModerationBulkRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user?->hasAnyRole(['yonetici', 'asistan', 'egitmen'])) {
            return false;
        }

        return $this->input('action') !== 'delete' || $user->hasRole('yonetici');
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:approve,reject,delete'],
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        return ['action' => 'işlem', 'ids' => 'seçim'];
    }
}

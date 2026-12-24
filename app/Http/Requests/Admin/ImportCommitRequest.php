<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Önizlemeyi onaylama. send_reset: yeni hesaplara parola belirleme bağlantısı (varsayılan kapalı). */
class ImportCommitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['send_reset' => ['sometimes', 'boolean']];
    }
}

<?php

namespace App\Http\Requests\Admin\Sales;

use Illuminate\Foundation\Http\FormRequest;

/** Fatura dışarıda (muhasebe programı) kesilir; numarası ve tarihi elle kaydedilir. e-Arşiv entegrasyonu yok. */
class InvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('yonetici');
    }

    public function rules(): array
    {
        return [
            'number' => ['nullable', 'string', 'max:60'],
            'issued_at' => ['nullable', 'date', 'required_with:number'],
        ];
    }

    public function attributes(): array
    {
        return ['number' => 'fatura numarası', 'issued_at' => 'fatura tarihi'];
    }
}

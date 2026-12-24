<?php

namespace App\Http\Requests\Admin;

use App\Enums\CertificateColor;
use App\Enums\CertificateLayout;
use App\Enums\CertificateOrientation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CertificateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // yetki denetleyicide Policy ile
    }

    public function rules(): array
    {
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'layout' => ['required', Rule::enum(CertificateLayout::class)],
            'orientation' => ['required', Rule::enum(CertificateOrientation::class)],
            'primary_color' => ['required', Rule::enum(CertificateColor::class)],
            'accent_color' => ['required', Rule::enum(CertificateColor::class)],
            'title' => ['required', 'string', 'max:160'],
            'intro_text' => ['nullable', 'string', 'max:500'],
            'body_text' => ['nullable', 'string', 'max:2000'],
            'signer1_name' => ['nullable', 'string', 'max:120'],
            'signer1_title' => ['nullable', 'string', 'max:120'],
            'signer2_name' => ['nullable', 'string', 'max:120'],
            'signer2_title' => ['nullable', 'string', 'max:120'],
            'show_logo' => ['boolean'],
            'show_qr' => ['boolean'],
            'background' => $image,
            'signer1_signature' => $image,
            'signer2_signature' => $image,
            'remove_background' => ['boolean'],
            'remove_signer1_signature' => ['boolean'],
            'remove_signer2_signature' => ['boolean'],
            'preview_course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'şablon adı', 'layout' => 'yerleşim', 'orientation' => 'yön', 'primary_color' => 'ana renk',
            'accent_color' => 'isim rengi', 'title' => 'başlık', 'intro_text' => 'giriş metni', 'body_text' => 'gövde metni',
            'signer1_name' => '1. imzacı', 'signer1_title' => '1. imzacı unvanı', 'signer2_name' => '2. imzacı', 'signer2_title' => '2. imzacı unvanı',
            'background' => 'arka plan görseli', 'signer1_signature' => '1. imza görseli', 'signer2_signature' => '2. imza görseli',
        ];
    }
}

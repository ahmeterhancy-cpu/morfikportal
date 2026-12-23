<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductType;
use App\Support\Shares;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    /** Dijital dosya türleri ve üst sınır (KB). Paylaşımlı hostingde upload_max_filesize de sınırlar. */
    public const FILE_MIMES = 'pdf,epub,zip,mp3,m4a,mp4';

    public const FILE_MAX_KB = 102400;

    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('yonetici');
    }

    public function rules(): array
    {
        $digital = $this->input('type') === ProductType::Digital->value;

        return [
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(ProductType::class)],
            'author' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['required', 'string', 'max:20'],
            'compare_price' => ['nullable', 'string', 'max:20'],
            'stock' => [$digital ? 'nullable' : 'required', 'integer', 'min:0', 'max:100000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'file' => ['nullable', 'file', 'mimes:'.self::FILE_MIMES, 'max:'.self::FILE_MAX_KB],
            'instructor_id' => ['nullable', 'integer', 'exists:users,id'],
        ] + Shares::RULES;
    }

    public function attributes(): array
    {
        return ['title' => 'ürün adı', 'type' => 'ürün türü', 'price' => 'fiyat', 'compare_price' => 'eski fiyat', 'stock' => 'stok', 'cover' => 'kapak görseli', 'file' => 'dosya'];
    }
}

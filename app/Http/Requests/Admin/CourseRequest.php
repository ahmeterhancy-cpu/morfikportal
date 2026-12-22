<?php

namespace App\Http\Requests\Admin;

use App\Enums\CourseStatus;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // yetki denetleyicide Policy ile
    }

    protected function prepareForValidation(): void
    {
        // TL girişi ("1.250,50") → kuruş
        foreach (['price', 'compare_price'] as $field) {
            if ($this->filled($field)) {
                $this->merge([$field => Money::parse((string) $this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('courses', 'slug')->ignore($this->route('course'))],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:100000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'instructor_id' => ['nullable', 'exists:users,id'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'compare_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'status' => ['required', Rule::enum(CourseStatus::class)],
            'level' => ['nullable', Rule::in(['baslangic', 'orta', 'ileri'])],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'location' => ['nullable', 'string', 'max:200'],
            'is_featured' => ['boolean'],
            'is_live_online' => ['nullable', 'boolean'],
            'certificate_enabled' => ['boolean'],
            'in_subscription' => ['boolean'],
        ] + \App\Support\Shares::RULES + [
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'başlık', 'slug' => 'adres', 'summary' => 'özet', 'price' => 'fiyat', 'compare_price' => 'eski fiyat', 'status' => 'durum', 'cover' => 'kapak görseli'];
    }
}

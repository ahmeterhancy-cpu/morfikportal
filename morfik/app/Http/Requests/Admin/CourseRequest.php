<?php

namespace App\Http\Requests\Admin;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Support\IntroVideo;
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

        // Tekrarlayıcı listeler: boş satırlar atılır, sıra korunur
        $clean = fn ($rows) => array_values(array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) $rows), fn ($v) => is_string($v) ? $v !== '' : $v !== null));
        $faq = array_values(array_filter(array_map(
            fn ($row) => is_array($row) ? ['q' => trim((string) ($row['q'] ?? '')), 'a' => trim((string) ($row['a'] ?? ''))] : null,
            (array) $this->input('faq', [])
        ), fn ($row) => $row && ($row['q'] !== '' || $row['a'] !== '')));

        $this->merge([
            'outcomes' => $clean($this->input('outcomes', [])),
            'requirements' => $clean($this->input('requirements', [])),
            'faq' => $faq,
            'access_months' => $this->filled('access_months') ? $this->input('access_months') : null,
            'published_at' => $this->filled('published_at') ? $this->input('published_at') : null,
            'prerequisite_course_id' => $this->filled('prerequisite_course_id') ? $this->input('prerequisite_course_id') : null,
        ]);
        if ($this->has('certificate_template_id') && ! $this->filled('certificate_template_id')) {
            $this->merge(['certificate_template_id' => null]);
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
            'certificate_template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
            'in_subscription' => ['boolean'],
            'intro_video_url' => ['nullable', 'url:http,https', 'max:500', function ($attribute, $value, $fail) {
                if (! IntroVideo::embedUrl($value)) {
                    $fail(__('Yalnız YouTube, Vimeo veya Bunny video bağlantısı girilebilir.'));
                }
            }],
            'outcomes' => ['array', 'max:20'],
            'outcomes.*' => ['string', 'max:300'],
            'requirements' => ['array', 'max:20'],
            'requirements.*' => ['string', 'max:300'],
            'faq' => ['array', 'max:30'],
            'faq.*.q' => ['required', 'string', 'max:300'],
            'faq.*.a' => ['required', 'string', 'max:3000'],
            'access_months' => ['nullable', 'integer', Rule::in(Course::ACCESS_MONTHS)],
            'published_at' => ['nullable', 'date'],
            'prerequisite_course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')->where('type', 'online')->whereNull('deleted_at'), Rule::notIn(array_filter([optional($this->route('course'))->id]))],
        ] + \App\Support\Shares::RULES + [
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'başlık', 'slug' => 'adres', 'summary' => 'özet', 'price' => 'fiyat', 'compare_price' => 'eski fiyat', 'status' => 'durum', 'cover' => 'kapak görseli', 'intro_video_url' => 'tanıtım videosu', 'outcomes' => 'kazanımlar', 'outcomes.*' => 'kazanım', 'requirements' => 'gereksinimler', 'requirements.*' => 'gereksinim', 'faq' => 'SSS', 'faq.*.q' => 'soru', 'faq.*.a' => 'cevap', 'access_months' => 'erişim süresi', 'published_at' => 'yayın tarihi', 'prerequisite_course_id' => 'ön koşul kurs'];
    }
}

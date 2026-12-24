<?php

namespace App\Http\Requests\Admin\Content;

class SlideRequest extends AdminRequest
{
    public const FEATURES = ['certificates', 'appointments', 'event_capacity', 'membership_page', 'shop', 'blog'];

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:160'],
            'text' => ['nullable', 'string', 'max:400'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'cta_url' => self::linkRule(),
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_alt' => ['nullable', 'string', 'max:200'],
            'feature' => ['nullable', 'in:'.implode(',', self::FEATURES)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', ...($this->filled('starts_at') ? ['after:starts_at'] : [])],
            'active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'başlık', 'cta_url' => 'düğme bağlantısı', 'image' => 'görsel', 'ends_at' => 'bitiş', 'starts_at' => 'başlangıç'];
    }

    public function messages(): array
    {
        return ['cta_url.regex' => __('Bağlantı / ile başlamalı (site içi) ya da https:// olmalı.')];
    }

    /** JSON'a yazılacak slayt alanları (görsel controller'da eklenir). */
    public function slideData(): array
    {
        $v = $this->validated();

        return [
            'eyebrow' => $v['eyebrow'] ?? null,
            'title' => $v['title'],
            'text' => $v['text'] ?? null,
            'cta_label' => $v['cta_label'] ?? null,
            'cta_url' => $v['cta_url'] ?? null,
            'image_alt' => $v['image_alt'] ?? null,
            'feature' => $v['feature'] ?? null,
            'starts_at' => $this->dateOrNull($v['starts_at'] ?? null)?->toIso8601String(),
            'ends_at' => $this->dateOrNull($v['ends_at'] ?? null)?->toIso8601String(),
            'active' => $this->boolean('active', true),
        ];
    }
}

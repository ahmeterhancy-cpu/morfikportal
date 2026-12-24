<?php

namespace App\Http\Requests\Admin\Content;

use App\Enums\AnnouncementPlacement;
use App\Enums\AnnouncementTone;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:1000'],
            'link_label' => ['nullable', 'string', 'max:60'],
            'link_url' => self::linkRule(),
            'placement' => ['required', Rule::enum(AnnouncementPlacement::class)],
            'tone' => ['required', Rule::enum(AnnouncementTone::class)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', ...($this->filled('starts_at') ? ['after:starts_at'] : [])],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'başlık', 'body' => 'metin', 'link_url' => 'bağlantı', 'placement' => 'yer', 'tone' => 'renk', 'image' => 'görsel', 'ends_at' => 'bitiş', 'starts_at' => 'başlangıç'];
    }

    public function messages(): array
    {
        return ['link_url.regex' => __('Bağlantı / ile başlamalı (site içi) ya da https:// olmalı.')];
    }

    public function payload(): array
    {
        $v = $this->validated();

        return [
            'title' => $v['title'], 'body' => $v['body'] ?? null,
            'link_label' => $v['link_label'] ?? null, 'link_url' => $v['link_url'] ?? null,
            'placement' => $v['placement'], 'tone' => $v['tone'],
            'starts_at' => $this->dateOrNull($v['starts_at'] ?? null), 'ends_at' => $this->dateOrNull($v['ends_at'] ?? null),
            'is_active' => $this->boolean('is_active'), 'sort_order' => (int) ($v['sort_order'] ?? 0),
        ];
    }
}

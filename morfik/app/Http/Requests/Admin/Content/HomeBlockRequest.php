<?php

namespace App\Http\Requests\Admin\Content;

use App\Models\HomeBlock;

/**
 * Ana sayfa bloğu: başlık + türüne göre yapılandırılmış alanlar. `settings` (JSON) gelişmiş
 * düzenleme içindir ve verilirse ayarların tamamını değiştirir; ardından yapılandırılmış alanlar eklenir.
 */
class HomeBlockRequest extends AdminRequest
{
    public const ICONS = ['book', 'award', 'ticket', 'calendar', 'leaf', 'users', 'star', 'shield', 'clock', 'phone', 'box', 'chart', 'help', 'layers', 'check'];

    /** Adet ayarı olan bloklar */
    public const LIMITED = ['featured_courses', 'upcoming_events', 'reviews', 'instructors', 'faq', 'books', 'posts', 'consulting'];

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:200'],
            'settings' => ['nullable', 'string', 'max:20000'],
            'is_active' => ['nullable', 'boolean'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'text' => ['nullable', 'string', 'max:1000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:24'],
            'items' => ['nullable', 'array', 'max:12'],
            'items.*.icon' => ['nullable', 'in:'.implode(',', self::ICONS)],
            'items.*.title' => ['nullable', 'string', 'max:120'],
            'items.*.text' => ['nullable', 'string', 'max:400'],
            'items.*.feature' => ['nullable', 'in:'.implode(',', SlideRequest::FEATURES)],
        ];
    }

    public function attributes(): array
    {
        return ['settings' => 'ayarlar', 'limit' => 'adet', 'items.*.title' => 'madde başlığı'];
    }

    /** @return array|null null = JSON geçersiz */
    public function blockSettings(HomeBlock $block): ?array
    {
        $settings = (array) ($block->settings ?? []);
        if (filled($this->input('settings'))) {
            $decoded = json_decode((string) $this->input('settings'), true);
            if (! is_array($decoded)) {
                return null;
            }
            $settings = $decoded;
        }

        foreach (['subtitle', 'text'] as $k) {
            if ($this->has($k)) {
                $settings[$k] = filled($this->input($k)) ? (string) $this->input($k) : null;
            }
        }
        if ($this->filled('limit') && in_array($block->type, self::LIMITED, true)) {
            $settings['limit'] = (int) $this->input('limit');
        }
        // items_present: madde düzenleyicisi formdaydı (hepsi kaldırıldıysa liste boşalır)
        if ($this->boolean('items_present') || is_array($this->input('items'))) {
            $settings['items'] = collect((array) $this->input('items', []))
                ->filter(fn ($i) => filled($i['title'] ?? null))
                ->map(fn ($i) => array_filter(['icon' => $i['icon'] ?? null, 'title' => trim($i['title']), 'text' => $i['text'] ?? null, 'feature' => $i['feature'] ?? null], fn ($v) => $v !== null && $v !== ''))
                ->values()->all();
        }

        return $settings;
    }
}

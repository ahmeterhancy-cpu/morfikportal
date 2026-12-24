<?php

namespace App\Models;

use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    protected $guarded = [];

    /** Koddan bağlantı verilen sayfalar: adresi değişmez, silinmez. */
    public const SYSTEM_SLUGS = ['hakkimizda'];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'published_at' => 'datetime',
            'show_in_footer' => 'boolean',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LegalVersion::class)->orderByDesc('version');
    }

    public function isSystem(): bool
    {
        return $this->kind === 'legal' || in_array($this->slug, self::SYSTEM_SLUGS, true);
    }

    public function publicUrl(): string
    {
        return match (true) {
            $this->kind === 'legal' => url('/yasal/'.$this->slug),
            $this->slug === 'hakkimizda' => url('/hakkimizda'),
            default => url('/sayfa/'.$this->slug),
        };
    }
}

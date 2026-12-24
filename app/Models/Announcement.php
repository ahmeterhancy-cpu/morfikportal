<?php

namespace App\Models;

use App\Enums\AnnouncementPlacement;
use App\Enums\AnnouncementTone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Site duyurusu: üst şerit veya ana sayfa açılır penceresi; tarih aralığıyla zamanlanır. */
class Announcement extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'placement' => AnnouncementPlacement::class,
            'tone' => AnnouncementTone::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function scopeCurrent(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function isCurrent(): bool
    {
        return $this->is_active && (! $this->starts_at || $this->starts_at->lte(now())) && (! $this->ends_at || $this->ends_at->gt(now()));
    }

    /** "Yayında", "Planlı", "Süresi doldu", "Kapalı" */
    public function stateLabel(): string
    {
        return match (true) {
            ! $this->is_active => __('Kapalı'),
            $this->ends_at && $this->ends_at->lte(now()) => __('Süresi doldu'),
            $this->starts_at && $this->starts_at->gt(now()) => __('Planlı'),
            default => __('Yayında'),
        };
    }

    /** Sayfa başına tek sorgu: geçerli duyurular (şerit + pencere). Tablo yoksa (kurulum) boş. */
    public static function forRequest(): Collection
    {
        $attrs = request()->attributes;
        if (! $attrs->has('mp.announcements')) {
            try {
                $attrs->set('mp.announcements', static::current()->orderBy('sort_order')->orderByDesc('id')->get());
            } catch (\Throwable) {
                $attrs->set('mp.announcements', collect());
            }
        }

        return $attrs->get('mp.announcements');
    }

    /** Ziyaretçinin kapattığını hatırlamak için içerik değişince yenilenen anahtar. */
    public function dismissKey(): string
    {
        return 'mp_ann_'.$this->id.'_'.substr(sha1($this->title.'|'.$this->updated_at), 0, 8);
    }
}

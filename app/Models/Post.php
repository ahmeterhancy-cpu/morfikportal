<?php

namespace App\Models;

use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Blog yazısı. Yayında + yayın tarihi gelmiş olan sitede görünür (ileri tarih = planlı). */
class Post extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', PageStatus::Published->value)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === PageStatus::Published && $this->published_at && $this->published_at->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->status === PageStatus::Published && $this->published_at && $this->published_at->gt(now());
    }

    public function url(): string
    {
        return url('/blog/'.$this->slug);
    }

    /** Dakika cinsinden okuma süresi (≈200 kelime/dk). */
    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 200));
    }

    public function summary(int $limit = 180): string
    {
        $text = filled($this->excerpt) ? (string) $this->excerpt : trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $this->body))));

        return \Illuminate\Support\Str::limit($text, $limit);
    }
}

<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => CourseType::class,
            'status' => CourseStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_live_online' => 'boolean',
            'certificate_enabled' => 'boolean',
            'in_subscription' => 'boolean',
            'outcomes' => 'array',
            'requirements' => 'array',
            'faq' => 'array',
            'access_months' => 'integer',
        ];
    }

    /** Erişim süresi seçenekleri (ay). null = ömür boyu. */
    public const ACCESS_MONTHS = [1, 3, 6, 12, 24];

    public function prerequisite()
    {
        return $this->belongsTo(self::class, 'prerequisite_course_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function sections()
    {
        return $this->hasMany(CourseSection::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }

    public function sessions()
    {
        return $this->hasMany(CourseSession::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function scopePublished($query)
    {
        // İleri tarihli yayın: published_at gelene kadar sitede görünmez
        return $query->where('status', CourseStatus::Published->value)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function isOnline(): bool
    {
        return $this->type === CourseType::Online;
    }

    /** Başlıktan benzersiz Türkçe-ASCII adres (çöptekiler dahil). */
    public static function uniqueSlug(string $title): string
    {
        $base = \Illuminate\Support\Str::slug($title, '-', 'tr') ?: 'egitim';
        $slug = $base;
        for ($i = 2; static::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Yayında ama yayın tarihi ileride mi? */
    public function isScheduled(): bool
    {
        return $this->status === CourseStatus::Published && $this->published_at?->isFuture();
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === CourseStatus::Published && ! $this->isScheduled() && ! $this->trashed();
    }

    public function publicUrl(): string
    {
        return url(($this->isOnline() ? '/egitimler/' : '/etkinlikler/').$this->slug);
    }

    public function introEmbedUrl(): ?string
    {
        return \App\Support\IntroVideo::embedUrl($this->intro_video_url);
    }

    public function accessLabel(): string
    {
        return $this->access_months ? __(':n ay erişim', ['n' => $this->access_months]) : __('Ömür boyu erişim');
    }

    /** Satın alımdan doğan erişimin bitişi (null = ömür boyu). */
    public function accessEndsAt(?\DateTimeInterface $from = null): ?\Illuminate\Support\Carbon
    {
        return $this->access_months ? \Illuminate\Support\Carbon::instance($from ?? now())->addMonthsNoOverflow($this->access_months) : null;
    }
}

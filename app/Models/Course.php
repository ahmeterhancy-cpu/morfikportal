<?php

namespace App\Models;

use App\Enums\CourseFormat;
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
            'format' => CourseFormat::class,
            'default_capacity' => 'integer',
            'is_free' => 'boolean',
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

    /** Yalnız saf online kurs (hibrit değil). İçerik/erişim için hasCurriculum() kullanın. */
    public function isOnline(): bool
    {
        return $this->type === CourseType::Online;
    }

    public function isHybrid(): bool
    {
        return $this->type === CourseType::Hybrid;
    }

    /** Online müfredat ve süreli erişim (online + hibrit). */
    public function hasCurriculum(): bool
    {
        return (bool) $this->type?->hasCurriculum();
    }

    /** Tarihli oturum, bilet, kontenjan (yüz yüze + hibrit). */
    public function hasSessions(): bool
    {
        return (bool) $this->type?->hasSessions();
    }

    /** Sitede ve listede gösterilen tür etiketi: Online / Hibrit / Yüz yüze / Canlı online / Atölye / Kamp. */
    public function kindLabel(): string
    {
        return match (true) {
            $this->format instanceof CourseFormat => $this->format->label(),
            $this->type === CourseType::InPerson && $this->is_live_online => __('Canlı online'),
            $this->type === CourseType::Online => __('Online'),
            default => $this->type?->label() ?? '',
        };
    }

    /** Kurs Oluşturucu tür kartı değeri: online | in_person | hybrid | workshop | camp. */
    public function kind(): string
    {
        return $this->format?->value ?? ($this->type?->value ?? CourseType::Online->value);
    }

    /** Başlıktan benzersiz Türkçe-ASCII adres (çöptekiler dahil). $ignoreId: düzenlenen kursun kendi adresi çakışma sayılmaz. */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::slug($title, '-', 'tr') ?: 'egitim';
        $taken = fn (string $s) => static::withTrashed()->where('slug', $s)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();
        $slug = $base;
        for ($i = 2; $taken($slug); $i++) {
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

    /** Online ve hibrit kurs /egitimler, yüz yüze etkinlik /etkinlikler altında. */
    public function publicUrl(): string
    {
        return url(($this->hasCurriculum() ? '/egitimler/' : '/etkinlikler/').$this->slug);
    }

    /** Yönetimdeki düzenleme (Kurs Oluşturucu) adresi; $step: temel | mufredat | fiyat | sertifika | yayin. */
    public function builderUrl(?string $step = null): string
    {
        $route = $this->type?->group() === 'in_person' ? 'admin.events.edit' : 'admin.courses.edit';

        return route($route, array_filter(['course' => $this->id, 'adim' => $step && $step !== 'temel' ? $step : null]));
    }

    /** Sitede "Ücretsiz" görünür ve ödeme almadan kaydolunur (fiyat 0). */
    public function isFree(): bool
    {
        return (int) $this->price === 0;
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

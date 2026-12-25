<?php

namespace App\Models;

use App\Enums\CourseFormat;
use App\Enums\CourseStatus;
use App\Enums\CourseType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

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
            'meeting_credits' => 'integer',
            'meeting_minutes' => 'integer',
            'meeting_validity_days' => 'integer',
            'meeting_instructors' => \App\Enums\MeetingInstructorScope::class,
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

    /** En çok eğitmen sayısı (Kurs Oluşturucu). */
    public const MAX_INSTRUCTORS = 10;

    protected static function booted(): void
    {
        // Sorumlu eğitmen (instructor_id) her zaman listede ve ilk sırada (eski tek eğitmenli akışlar, fabrikalar, içe aktarma)
        static::saved(function (Course $course) {
            if ($course->instructor_id && ($course->wasRecentlyCreated || $course->wasChanged('instructor_id'))) {
                $course->ensureLeadInstructor();
            }
        });
    }

    /** Sorumlu eğitmen (listede ilk). Erişim/kapsam için instructors() kullanın. */
    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /** Kursun tüm eğitmenleri, sıralı (ilk = sorumlu). */
    public function instructors()
    {
        return $this->belongsToMany(User::class, 'course_instructor')
            ->withPivot(['share_pct', 'sort_order'])->withTimestamps()
            ->orderByPivot('sort_order')->orderBy('course_instructor.id');
    }

    /** Kullanıcı bu kursun eğitmenlerinden biri mi? */
    public function hasInstructor(User|int|null $user): bool
    {
        $id = $user instanceof User ? $user->id : $user;
        if (! $id) {
            return false;
        }
        if ((int) $this->instructor_id === (int) $id) {
            return true;
        }

        return $this->relationLoaded('instructors')
            ? $this->instructors->contains('id', $id)
            : $this->exists && DB::table('course_instructor')->where('course_id', $this->id)->where('user_id', $id)->exists();
    }

    /** Kullanıcının eğitmenlerinden biri olduğu kurslar. */
    public function scopeForInstructor($query, int $userId)
    {
        return $query->whereIn($query->qualifyColumn('id'), fn ($q) => $q->select('course_id')->from('course_instructor')->where('user_id', $userId));
    }

    /**
     * Eğitmen listesini sıralı yazar; ilk kişi sorumlu (instructor_id). Kişiler değişirse pay yüzdeleri sıfırlanır (eşit bölüşüm).
     *
     * @param  list<int>  $userIds
     */
    public function syncInstructors(array $userIds): void
    {
        $userIds = array_values(array_unique(array_map('intval', array_filter($userIds))));
        $current = DB::table('course_instructor')->where('course_id', $this->id)->pluck('share_pct', 'user_id')->all();
        $sameMembers = collect(array_keys($current))->sort()->values()->all() === collect($userIds)->sort()->values()->all();

        $rows = [];
        foreach ($userIds as $i => $id) {
            $rows[$id] = ['sort_order' => $i, 'share_pct' => $sameMembers ? ($current[$id] ?? null) : null];
        }
        $this->instructors()->sync($rows);

        $lead = $userIds[0] ?? null;
        if ((int) $this->instructor_id !== (int) $lead) {
            $this->instructor_id = $lead;
            $this->saveQuietly();
        }
        $this->unsetRelation('instructors');
    }

    /**
     * Eğitmen payı yüzdeleri; null = eşit bölüşüm. Dolu ise toplam 100 olmalı (doğrulama formda).
     *
     * @param  array<int, int|null>|null  $shares  kullanıcı id => yüzde
     */
    public function setInstructorShares(?array $shares): void
    {
        $ids = DB::table('course_instructor')->where('course_id', $this->id)->pluck('user_id');
        foreach ($ids as $id) {
            DB::table('course_instructor')->where('course_id', $this->id)->where('user_id', $id)
                ->update(['share_pct' => $shares === null ? null : ($shares[$id] ?? null), 'updated_at' => now()]);
        }
        $this->unsetRelation('instructors');
    }

    /** Sorumlu eğitmeni listeye ekler ve ilk sıraya alır. */
    public function ensureLeadInstructor(): void
    {
        $ids = DB::table('course_instructor')->where('course_id', $this->id)->orderBy('sort_order')->orderBy('id')->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        $lead = (int) $this->instructor_id;
        if (($ids[0] ?? null) === $lead) {
            return;
        }
        $this->syncInstructors(array_merge([$lead], array_values(array_diff($ids, [$lead]))));
    }

    /** Eğitmen adları virgülle (sertifika, liste). */
    public function instructorNames(): string
    {
        return $this->instructors->pluck('name')->filter()->implode(', ');
    }

    /** Liste/kart etiketi: sorumlu eğitmen, birden fazlaysa "+N". */
    public function instructorSummary(): ?string
    {
        $list = $this->instructors;
        if ($list->isEmpty()) {
            return null; // sorumlu eğitmen her zaman listede
        }

        return $list->first()->name.($list->count() > 1 ? ' +'.($list->count() - 1) : '');
    }

    /**
     * Eğitmen payını kişilere böler (kuruş, toplam tam). Tüm yüzdeler dolu ve toplam 100 ise yüzdeyle, değilse eşit; artan kuruş sorumluya.
     *
     * @return array<int, int> kullanıcı id => tutar
     */
    public function splitInstructorAmount(int $amount): array
    {
        $members = DB::table('course_instructor')->where('course_id', $this->id)->orderBy('sort_order')->orderBy('id')->get(['user_id', 'share_pct']);
        if ($members->isEmpty()) {
            return $this->instructor_id ? [(int) $this->instructor_id => $amount] : [];
        }

        return \App\Support\InstructorSplit::split($amount, $members->map(fn ($m) => [(int) $m->user_id, $m->share_pct === null ? null : (int) $m->share_pct])->all());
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

    /** Kursla birebir görüşme hakkı veriliyor mu (randevu modülü açıksa). */
    public function offersMeetings(): bool
    {
        return (int) $this->meeting_credits > 0 && feature('appointments');
    }

    /** "2 birebir görüşme (60 dk)" */
    public function meetingLabel(): string
    {
        return __(':n birebir görüşme (:m dk)', ['n' => (int) $this->meeting_credits, 'm' => (int) ($this->meeting_minutes ?: 60)]);
    }

    /** Görüşme hakkının kullanılabildiği eğitmenler (kimlikler). @return list<int> */
    public function meetingInstructorIds(): array
    {
        if ($this->meeting_instructors === \App\Enums\MeetingInstructorScope::Lead) {
            return array_values(array_filter([(int) $this->instructor_id]));
        }
        $ids = $this->relationLoaded('instructors')
            ? $this->instructors->pluck('id')->all()
            : DB::table('course_instructor')->where('course_id', $this->id)->orderBy('sort_order')->pluck('user_id')->all();

        return array_values(array_unique(array_map('intval', $ids ?: array_filter([$this->instructor_id]))));
    }
}

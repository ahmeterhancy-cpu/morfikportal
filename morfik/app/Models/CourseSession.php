<?php

namespace App\Models;

use App\Enums\EventSessionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseSession extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => EventSessionStatus::class,
            'waitlist_enabled' => 'boolean',
            'min_attendance_days' => 'integer',
        ];
    }

    /**
     * Her oturumun en az bir günü olur: günsüz oluşturulan oturuma (fabrika, seed, eski form) başlangıç–bitişten tek gün eklenir.
     * Tek günlük oturumun saatleri değişince gün de güncellenir.
     */
    protected static function booted(): void
    {
        static::created(function (self $session) {
            if (! $session->days()->exists()) {
                $session->days()->create(['starts_at' => $session->starts_at, 'ends_at' => $session->ends_at, 'sort_order' => 0]);
            }
        });
        static::updated(function (self $session) {
            if ($session->wasChanged(['starts_at', 'ends_at']) && $session->days()->count() === 1) {
                $session->days()->first()->update(['starts_at' => $session->starts_at, 'ends_at' => $session->ends_at]);
            }
        });
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function days()
    {
        return $this->hasMany(EventSessionDay::class)->orderBy('starts_at')->orderBy('id');
    }

    public function attendances()
    {
        return $this->hasManyThrough(Attendance::class, Ticket::class, 'course_session_id', 'ticket_id');
    }

    /** Gün sayısı; ilişki yüklü değilse sayım sorgusu (tembel yükleme kapalı). */
    public function dayCount(): int
    {
        return $this->relationLoaded('days') ? $this->days->count() : $this->days()->count();
    }

    public function isMultiDay(): bool
    {
        return $this->dayCount() > 1;
    }

    /** Sertifika için gereken katılım günü: ayar (boş = tüm günler), gün sayısını aşamaz, en az 1. */
    public function requiredAttendanceDays(): int
    {
        $total = max(1, $this->loadMissing('days')->days->count());

        return max(1, min($this->min_attendance_days ?: $total, $total));
    }

    /** Bugünün günü; yoksa tek günlük oturumda o gün (yoklama varsayılanı). */
    public function defaultCheckInDay(): ?EventSessionDay
    {
        $this->loadMissing('days');

        return $this->days->first(fn (EventSessionDay $d) => $d->isToday())
            ?? ($this->days->count() === 1 ? $this->days->first() : null);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'course_session_id');
    }

    public function waitlists()
    {
        return $this->hasMany(Waitlist::class, 'course_session_id');
    }

    /** Satılabilir yer sayısı; null = sınırsız. */
    public function remainingCapacity(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->tickets()->where('status', '!=', 'cancelled')->count());
    }

    public function effectivePrice(): int
    {
        return $this->price ?? (int) $this->course->price;
    }

    /** Canlı online oturum (mekân yerine toplantı bağlantısı). */
    public function isOnline(): bool
    {
        return (bool) $this->course->is_live_online;
    }

    /** Liste ve biletlerde gösterilen yer: "Canlı online" ya da mekân. */
    public function placeLabel(): ?string
    {
        return $this->isOnline() ? __('Canlı online') : ($this->venue ?: $this->course->location);
    }

    /** Toplantı bağlantısı başlamadan `appointments.link_visible_minutes` dk önce, bitene kadar görünür. */
    public function linkVisible(): bool
    {
        return $this->isOnline() && $this->meeting_url
            && now()->between($this->starts_at->copy()->subMinutes((int) setting('appointments.link_visible_minutes', 15)), $this->ends_at);
    }
}

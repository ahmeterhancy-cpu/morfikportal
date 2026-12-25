<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Görüşme hakkı. İki kaynak: danışmanlık paketi (consulting_package_id; herhangi bir müsait eğitmenle) veya
 * eğitim (course_id; kursun eğitmenleriyle, yalnız online, süre duration_minutes).
 */
class ConsultingCredit extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'duration_minutes' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(ConsultingPackage::class, 'consulting_package_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'consulting_credit_id');
    }

    /** Kalan hakkı olan, süresi dolmamış haklar. */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('remaining', '>', 0)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isUsable(): bool
    {
        return $this->remaining > 0 && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function isCourseCredit(): bool
    {
        return $this->course_id !== null;
    }

    public function title(): string
    {
        if ($this->isCourseCredit()) {
            return __(':course · birebir görüşme', ['course' => $this->loadMissing('course')->course?->title ?? __('Eğitim')]);
        }

        return $this->loadMissing('package')->package?->title ?? __('Görüşme hakkı');
    }

    public function durationMinutes(): int
    {
        return (int) ($this->duration_minutes ?: ($this->loadMissing('package')->package?->duration_minutes ?: 60));
    }

    public function allowsOnline(): bool
    {
        return $this->isCourseCredit() || ($this->loadMissing('package')->package?->delivery?->allowsOnline() ?? true);
    }

    /** Yüz yüze görüşülebilen şehirler (kurs hakkı yalnız online). @return list<string> */
    public function cities(): array
    {
        return $this->isCourseCredit() ? [] : ($this->loadMissing('package')->package?->cities() ?? []);
    }

    /** Hakkın kullanılabileceği eğitmenler; null = herhangi bir eğitmen (paket). @return list<int>|null */
    public function instructorIds(): ?array
    {
        if (! $this->isCourseCredit()) {
            return null;
        }

        return $this->loadMissing('course')->course?->meetingInstructorIds() ?? [];
    }

    public function allowsInstructor(User|int $instructor): bool
    {
        $ids = $this->instructorIds();

        return $ids === null || in_array($instructor instanceof User ? $instructor->id : $instructor, $ids, true);
    }
}

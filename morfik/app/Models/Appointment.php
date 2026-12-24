<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            $a->slot_key = $a->status === AppointmentStatus::Cancelled ? null : $a->instructor_id.'|'.$a->starts_at->format('YmdHi');
        });
    }

    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'reminded_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function credit()
    {
        return $this->belongsTo(ConsultingCredit::class, 'consulting_credit_id');
    }

    /** Görüşme bağlantısı yalnız başlangıçtan X dk önce ve bitişe kadar öğrenciye gösterilir. */
    public function linkVisible(): bool
    {
        return $this->meeting_url
            && $this->status === AppointmentStatus::Scheduled
            && now()->between($this->starts_at->copy()->subMinutes((int) setting('appointments.link_visible_minutes', 15)), $this->ends_at);
    }

    public function durationMinutes(): int
    {
        return (int) max(1, $this->starts_at->diffInMinutes($this->ends_at));
    }

    /** Öğrenci iptal/erteleme için son an: başlangıçtan `appointments.cancel_hours` saat önce. */
    public function changeDeadline(): \Illuminate\Support\Carbon
    {
        return $this->starts_at->copy()->subHours((int) setting('appointments.cancel_hours', 24));
    }

    /** Öğrenci bu randevuyu kendisi erteleyebilir mi (süre + erteleme hakkı). */
    public function canBeRescheduledByStudent(): bool
    {
        return $this->status === AppointmentStatus::Scheduled
            && now()->lte($this->changeDeadline())
            && $this->reschedule_count < (int) setting('appointments.student_reschedule_limit', 1);
    }
}

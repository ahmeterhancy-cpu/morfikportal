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
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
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
}

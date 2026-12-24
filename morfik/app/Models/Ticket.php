<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function session()
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }

    /** İlk yoklama kaydı (tek günlük oturumda tek kayıt). */
    public function attendance()
    {
        return $this->hasOne(Attendance::class)->oldestOfMany('checked_in_at');
    }

    /** Gün bazlı yoklama kayıtları. */
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
}

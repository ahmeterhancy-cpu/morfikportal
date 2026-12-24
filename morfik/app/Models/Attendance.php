<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Yoklama: bilet başına, oturum günü başına bir kayıt. */
class Attendance extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
        ];
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function day()
    {
        return $this->belongsTo(EventSessionDay::class, 'event_session_day_id');
    }
}

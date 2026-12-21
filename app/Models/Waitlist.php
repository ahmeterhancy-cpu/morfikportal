<?php

namespace App\Models;

use App\Enums\WaitlistStatus;
use Illuminate\Database\Eloquent\Model;

class Waitlist extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => WaitlistStatus::class,
            'offered_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function session()
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

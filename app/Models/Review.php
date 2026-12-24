<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'show_on_home' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}

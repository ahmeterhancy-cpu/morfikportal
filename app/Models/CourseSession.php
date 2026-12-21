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
        ];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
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
}

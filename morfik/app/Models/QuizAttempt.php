<?php

namespace App\Models;

use App\Enums\QuizAttemptStatus;
use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'status' => 'graded',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuizAttemptStatus::class,
            'score' => 'integer',
            'points_earned' => 'integer',
            'points_total' => 'integer',
            'passed' => 'boolean',
            'answers' => 'array',
            'layout' => 'array',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function grader()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    public function answerRows()
    {
        return $this->hasMany(QuizAnswer::class);
    }

    public function isOpen(): bool
    {
        return $this->status === QuizAttemptStatus::InProgress;
    }

    public function isPending(): bool
    {
        return $this->status === QuizAttemptStatus::PendingReview;
    }

    /** Geçen süre (sn); bitmemişse null */
    public function durationSeconds(): ?int
    {
        if (! $this->started_at || ! $this->completed_at) {
            return null;
        }

        return max(0, (int) $this->started_at->diffInSeconds($this->completed_at));
    }
}

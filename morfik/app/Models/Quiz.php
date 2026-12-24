<?php

namespace App\Models;

use App\Enums\QuizShowAnswers;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'show_answers' => 'after_submit',
        'shuffle_questions' => false,
        'shuffle_options' => false,
    ];

    protected function casts(): array
    {
        return [
            'pass_score' => 'integer',
            'time_limit_minutes' => 'integer',
            'max_attempts' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_answers' => QuizShowAnswers::class,
        ];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function questions()
    {
        return $this->hasMany(QuizQuestion::class);
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /** Yönetici tümünü, eğitmen yalnız kendi kurslarının, asistan tümünün sınavlarını görür. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['yonetici', 'asistan'])) {
            return $query;
        }

        return $query->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id));
    }

    /** Sorular sıralı, seçenekleri sıralı. */
    public function sortedQuestions(): \Illuminate\Support\Collection
    {
        return $this->questions()->orderBy('sort_order')->orderBy('id')
            ->with(['options' => fn ($o) => $o->orderBy('sort_order')->orderBy('id')])->get();
    }

    public function totalPoints(): int
    {
        return (int) $this->questions()->sum('points');
    }

    public function revealsAnswers(): bool
    {
        return $this->show_answers !== QuizShowAnswers::Never;
    }
}

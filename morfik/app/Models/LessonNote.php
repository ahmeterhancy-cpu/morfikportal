<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Öğrencinin derse kendisi için aldığı not; isteğe bağlı video anı. Yalnız sahibi görür. */
class LessonNote extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'position_seconds' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function timeLabel(): ?string
    {
        return $this->position_seconds !== null ? Lesson::formatDuration($this->position_seconds) : null;
    }
}

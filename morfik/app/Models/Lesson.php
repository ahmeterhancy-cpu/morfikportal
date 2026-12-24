<?php

namespace App\Models;

use App\Enums\LessonType;
use App\Enums\VideoProviderType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => LessonType::class,
            'video_provider' => VideoProviderType::class,
            'is_preview' => 'boolean',
            'duration_seconds' => 'integer',
            'drip_days' => 'integer',
            'available_at' => 'datetime',
            'live_starts_at' => 'datetime',
        ];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function attachments()
    {
        return $this->hasMany(LessonAttachment::class);
    }

    public function progress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function notes()
    {
        return $this->hasMany(LessonNote::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function isVideo(): bool
    {
        return $this->type === LessonType::Video;
    }

    /** Süre etiketi: 12:05 veya 1:02:05. */
    public function durationLabel(): ?string
    {
        return $this->duration_seconds > 0 ? self::formatDuration($this->duration_seconds) : null;
    }

    public static function formatDuration(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
    }

    /** "12" (dakika), "12:30" (dk:sn) veya "1:02:30" (sa:dk:sn) → saniye. Geçersizse null. */
    public static function parseDuration(?string $value): ?int
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 0;
        }
        if (preg_match('/^\d{1,4}$/', $value)) {
            return (int) $value * 60;
        }
        if (preg_match('/^(\d{1,3}):([0-5]?\d)$/', $value, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (preg_match('/^(\d{1,2}):([0-5]?\d):([0-5]?\d)$/', $value, $m)) {
            return (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3];
        }

        return null;
    }
}

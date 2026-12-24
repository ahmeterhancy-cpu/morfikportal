<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Oturumun bir günü (çok günlü atölye/kamp). Yoklama gün bazında alınır. */
class EventSessionDay extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function session()
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function isToday(): bool
    {
        return $this->starts_at->isSameDay(now());
    }

    /** Elle girilen etiket ya da "2. gün · 5 Kas". */
    public function displayLabel(?int $index = null): string
    {
        if ($this->label) {
            return $this->label;
        }
        $date = $this->starts_at->copy()->locale('tr')->translatedFormat('j M');

        return $index ? __(':n. gün · :d', ['n' => $index, 'd' => $date]) : $date;
    }

    /** "5 Kasım 2026 · 10:00–17:00" */
    public function whenLabel(): string
    {
        return tr_date_long($this->starts_at).' · '.$this->starts_at->format('H:i').'–'.$this->ends_at->format('H:i');
    }
}

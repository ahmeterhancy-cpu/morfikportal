<?php

namespace App\Services\Calendar;

use App\Enums\AppointmentStatus;
use App\Enums\CourseType;
use App\Enums\EventSessionStatus;
use App\Models\Appointment;
use App\Models\CalendarEvent;
use App\Models\EventSessionDay;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Takvim öğeleri (yönetim ve site). Her öğe: date (Y-m-d), time, title, meta, url, tone, kind.
 * Çok günlü elle kayıt her gününe yazılır.
 */
class CalendarFeed
{
    /** Yönetim takvimi: oturum günleri, canlı dersler, randevular (modül açıksa), elle kayıtlar. Eğitmen yalnız kendi içeriğini görür. */
    public function admin(User $user, Carbon $from, Carbon $to): Collection
    {
        $own = ! $user->hasAnyRole(['yonetici', 'asistan']) ? $user->id : null;
        $items = collect();

        $days = EventSessionDay::with('session.course', 'session.days')
            ->whereBetween('starts_at', [$from, $to])
            ->whereHas('session.course', fn ($c) => $c->when($own, fn ($q) => $q->where('instructor_id', $own)))
            ->orderBy('starts_at')->get();
        foreach ($days as $day) {
            $s = $day->session;
            $cancelled = $s->status === EventSessionStatus::Cancelled;
            $items->push($this->item($day->starts_at, $s->course->title, url('/yonetim/oturumlar/'.$s->id.'/yoklama?gun='.$day->id),
                $cancelled ? 'neutral' : 'brand', 'session',
                trim(($s->isMultiDay() ? $day->displayLabel($s->days->search(fn ($d) => $d->id === $day->id) + 1).' · ' : '').($cancelled ? __('İptal') : ($s->placeLabel() ?? '')), ' ·'),
                $day->starts_at->format('H:i').'–'.$day->ends_at->format('H:i')));
        }

        $lessons = Lesson::with('course')->whereNotNull('live_starts_at')->whereBetween('live_starts_at', [$from, $to])
            ->whereHas('course', fn ($c) => $c->when($own, fn ($q) => $q->where('instructor_id', $own)))
            ->orderBy('live_starts_at')->get();
        foreach ($lessons as $lesson) {
            $items->push($this->item($lesson->live_starts_at, $lesson->title, url('/yonetim/kurslar/'.$lesson->course_id.'/mufredat'), 'accent', 'live', __('Canlı ders').' · '.$lesson->course?->title));
        }

        if (feature('appointments')) {
            $appointments = Appointment::with(['user', 'instructor'])->whereBetween('starts_at', [$from, $to])
                ->where('status', '!=', AppointmentStatus::Cancelled->value)
                ->when($own, fn ($q) => $q->where('instructor_id', $own))
                ->orderBy('starts_at')->get();
            foreach ($appointments as $a) {
                $items->push($this->item($a->starts_at, __('Randevu: :n', ['n' => $a->user?->name]), url('/yonetim/danismanlik/takvim?tarih='.$a->starts_at->format('Y-m-d').'&randevu='.$a->id), 'success', 'appointment', $a->instructor?->name,
                    $a->starts_at->format('H:i').'–'.$a->ends_at->format('H:i')));
            }
        }

        $custom = CalendarEvent::where('starts_at', '<=', $to)
            ->where(fn ($q) => $q->where('ends_at', '>=', $from)->orWhere(fn ($q) => $q->whereNull('ends_at')->where('starts_at', '>=', $from)))
            ->orderBy('starts_at')->get();
        foreach ($custom as $e) {
            $first = $e->starts_at->copy()->startOfDay();
            $last = ($e->ends_at && $e->ends_at->gt($e->starts_at) ? $e->ends_at : $e->starts_at)->copy()->startOfDay();
            for ($d = $first->copy(), $i = 0; $d->lte($last) && $i < 62; $d->addDay(), $i++) {
                if ($d->lt($from->copy()->startOfDay()) || $d->gt($to)) {
                    continue;
                }
                $at = $i === 0 ? $e->starts_at : $d->copy();
                $items->push($this->item($at, $e->title, url('/yonetim/takvim?ay='.$e->starts_at->format('Y-m').'&duzenle='.$e->id), $e->type->tone(), 'custom',
                    $e->type->label().($e->location ? ' · '.$e->location : ''), $i === 0 && $e->starts_at->format('H:i') !== '00:00' ? $e->starts_at->format('H:i') : null));
            }
        }

        return $items->sortBy(fn ($i) => $i['date'].' '.($i['time'] ?? '00:00'))->values();
    }

    /** Site takvimi: yayımlanmış etkinliklerin bitmemiş, iptal olmayan oturum günleri. */
    public function public(Carbon $from, Carbon $to): Collection
    {
        $days = EventSessionDay::with('session.course', 'session.days')
            ->whereBetween('starts_at', [$from, $to])
            ->where('ends_at', '>=', now())
            ->whereHas('session', fn ($s) => $s->where('status', '!=', EventSessionStatus::Cancelled->value)
                ->whereHas('course', fn ($c) => $c->published()->whereIn('type', \App\Enums\CourseType::sessionValues())))
            ->orderBy('starts_at')->get();

        return $days->map(function (EventSessionDay $day) {
            $s = $day->session;
            $meta = $s->isMultiDay() ? $day->displayLabel($s->days->search(fn ($d) => $d->id === $day->id) + 1) : null;

            return $this->item($day->starts_at, $s->course->title, $s->course->publicUrl(), $s->course->is_live_online ? 'accent' : 'brand', 'session',
                trim(($meta ? $meta.' · ' : '').($s->placeLabel() ?? ''), ' ·'), $day->starts_at->format('H:i').'–'.$day->ends_at->format('H:i'));
        })->values();
    }

    /** ?ay=2027-01 → ayın ilk günü; geçersizse bu ay. */
    public static function month(?string $value): Carbon
    {
        if (is_string($value) && preg_match('/^(\d{4})-(\d{2})$/', $value, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12 && (int) $m[1] >= 2000 && (int) $m[1] <= 2100) {
            return Carbon::create((int) $m[1], (int) $m[2], 1)->startOfDay();
        }

        return now()->startOfMonth();
    }

    /** Ay ızgarası: pazartesiden başlar, pazar biter. @return array{0: Carbon, 1: Carbon} */
    public static function grid(Carbon $month): array
    {
        return [$month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY), $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->endOfDay()];
    }

    private function item(Carbon $at, string $title, ?string $url, string $tone, string $kind, ?string $meta = null, ?string $time = null): array
    {
        return [
            'date' => $at->toDateString(), 'time' => $time ?? $at->format('H:i'), 'title' => $title,
            'meta' => $meta ?: null, 'url' => $url, 'tone' => $tone, 'kind' => $kind,
        ];
    }
}

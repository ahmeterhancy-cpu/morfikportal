<?php

namespace App\Services\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\AvailabilityRule;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Eğitmenin müsait saatleri: haftalık kurallar + gün istisnaları − mevcut randevular − geçmiş/çok yakın saatler.
 * Tüm saatler uygulama saat dilimindedir (Asia/Famagusta).
 */
class AvailabilityService
{
    /** @return list<Carbon> o güne ait boş randevu başlangıçları */
    public function slots(User $instructor, Carbon $date, int $durationMinutes): array
    {
        $date = $date->copy()->startOfDay();
        $windows = $this->windows($instructor, $date);
        $busy = Appointment::where('instructor_id', $instructor->id)->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->whereBetween('starts_at', [$date, $date->copy()->endOfDay()->addDay()])->get(['starts_at', 'ends_at']);
        $earliest = now()->addHours((int) setting('appointments.min_lead_hours', 12));

        $slots = [];
        foreach ($windows as [$from, $to, $step]) {
            for ($t = $from->copy(); $t->copy()->addMinutes($durationMinutes)->lte($to); $t->addMinutes($step)) {
                $end = $t->copy()->addMinutes($durationMinutes);
                if ($t->lt($earliest) || $busy->contains(fn ($b) => $t->lt($b->ends_at) && $end->gt($b->starts_at))) {
                    continue;
                }
                $slots[$t->timestamp] = $t->copy();
            }
        }
        ksort($slots);

        return array_values($slots);
    }

    public function isAvailable(User $instructor, Carbon $start, int $durationMinutes): bool
    {
        return collect($this->slots($instructor, $start, $durationMinutes))->contains(fn ($s) => $s->equalTo($start));
    }

    /** Önümüzdeki günler içinde en az bir boş saati olan günler. @return list<string> Y-m-d */
    public function openDays(User $instructor, int $durationMinutes, int $days = 30): array
    {
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $day = now()->startOfDay()->addDays($i);
            if ($this->slots($instructor, $day, $durationMinutes)) {
                $out[] = $day->format('Y-m-d');
            }
        }

        return $out;
    }

    /** @return list<array{0: Carbon, 1: Carbon, 2: int}> [başlangıç, bitiş, adım dk] */
    private function windows(User $instructor, Carbon $date): array
    {
        $exceptions = AvailabilityException::where('instructor_id', $instructor->id)->whereDate('date', $date)->get();
        if ($exceptions->contains(fn ($e) => ! $e->is_available && ! $e->start_time)) {
            return []; // tüm gün kapalı
        }

        $windows = AvailabilityRule::where('instructor_id', $instructor->id)->where('weekday', $date->isoWeekday())->get()
            ->map(fn ($r) => [$this->at($date, $r->start_time), $this->at($date, $r->end_time), (int) $r->slot_minutes])->all();

        foreach ($exceptions->where('is_available', true)->whereNotNull('start_time') as $e) {
            $windows[] = [$this->at($date, $e->start_time), $this->at($date, $e->end_time), 60]; // ek mesai
        }

        $blocks = $exceptions->where('is_available', false)->whereNotNull('start_time')->map(fn ($e) => [$this->at($date, $e->start_time), $this->at($date, $e->end_time)]);
        if ($blocks->isEmpty()) {
            return $windows;
        }

        // Kapalı aralıkları pencerelerden çıkar
        $result = [];
        foreach ($windows as [$from, $to, $step]) {
            $parts = [[$from, $to]];
            foreach ($blocks as [$bFrom, $bTo]) {
                $next = [];
                foreach ($parts as [$pFrom, $pTo]) {
                    if ($bTo->lte($pFrom) || $bFrom->gte($pTo)) {
                        $next[] = [$pFrom, $pTo];

                        continue;
                    }
                    if ($bFrom->gt($pFrom)) {
                        $next[] = [$pFrom, $bFrom];
                    }
                    if ($bTo->lt($pTo)) {
                        $next[] = [$bTo, $pTo];
                    }
                }
                $parts = $next;
            }
            foreach ($parts as [$pFrom, $pTo]) {
                $result[] = [$pFrom, $pTo, $step];
            }
        }

        return $result;
    }

    private function at(Carbon $date, string $time): Carbon
    {
        return $date->copy()->setTimeFromTimeString($time);
    }
}

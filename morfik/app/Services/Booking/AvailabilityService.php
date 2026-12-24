<?php

namespace App\Services\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\AvailabilityRule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Eğitmenin müsait saatleri: haftalık kurallar (aktif olanlar) + gün istisnaları − mevcut randevular (ara süresiyle)
 * − geçmiş/`appointments.min_lead_hours` saatten yakın saatler − `appointments.max_days_ahead` günden ileri tarihler.
 * Tüm saatler uygulama saat dilimindedir (Asia/Famagusta).
 */
class AvailabilityService
{
    /** @var array<int, Collection<int, AvailabilityRule>> eğitmen → aktif kurallar (istek içi önbellek) */
    private array $rules = [];

    /**
     * @param  ?int  $ignoreAppointmentId  ertelemede randevunun kendi saati dolu sayılmaz
     * @return list<Carbon> o güne ait boş randevu başlangıçları
     */
    public function slots(User $instructor, Carbon $date, int $durationMinutes, ?int $ignoreAppointmentId = null): array
    {
        $date = $date->copy()->startOfDay();
        if ($date->gt($this->lastBookableDay())) {
            return [];
        }
        $earliest = now()->addHours((int) setting('appointments.min_lead_hours', 12));

        return collect($this->candidates($instructor, $date, $durationMinutes, $ignoreAppointmentId))
            ->filter(fn ($s) => $s['available'] && $s['starts_at']->gte($earliest))
            ->map(fn ($s) => $s['starts_at'])->values()->all();
    }

    public function isAvailable(User $instructor, Carbon $start, int $durationMinutes, ?int $ignoreAppointmentId = null): bool
    {
        return collect($this->slots($instructor, $start, $durationMinutes, $ignoreAppointmentId))->contains(fn ($s) => $s->equalTo($start));
    }

    /** Önümüzdeki günler içinde en az bir boş saati olan günler. @return list<string> Y-m-d */
    public function openDays(User $instructor, int $durationMinutes, ?int $days = null): array
    {
        return array_keys($this->bookableDays($instructor, $durationMinutes, $days));
    }

    /**
     * Öğrenci saat seçici için: boş saati olan gün → saatler.
     *
     * @return array<string, list<string>> ['2030-01-08' => ['10:00', '11:00'], …]
     */
    public function bookableDays(User $instructor, int $durationMinutes, ?int $days = null, ?int $ignoreAppointmentId = null): array
    {
        $days ??= $this->maxDaysAhead() + 1;
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $day = now()->startOfDay()->addDays($i);
            $slots = $this->slots($instructor, $day, $durationMinutes, $ignoreAppointmentId);
            if ($slots) {
                $out[$day->format('Y-m-d')] = array_map(fn ($s) => $s->format('H:i'), $slots);
            }
        }

        return $out;
    }

    /**
     * Yönetim takvimi için kural saatleri (geçmiş ve yakın saatler dahil), dolu/boş bilgisiyle.
     *
     * @return list<array{time: string, starts_at: Carbon, ends_at: Carbon, available: bool}>
     */
    public function staffGrid(User $instructor, Carbon $date): array
    {
        $date = $date->copy()->startOfDay();
        $out = [];
        foreach ($this->windows($instructor, $date) as [$from, $to, $step]) {
            for ($t = $from->copy(); $t->copy()->addMinutes($step)->lte($to); $t->addMinutes($step)) {
                $out[$t->format('H:i')] = ['time' => $t->format('H:i'), 'starts_at' => $t->copy(), 'ends_at' => $t->copy()->addMinutes($step)];
            }
        }
        ksort($out);
        $busy = $this->busy($instructor, $date);

        return array_values(array_map(fn ($s) => $s + ['available' => ! $busy->contains(fn ($b) => $s['starts_at']->lt($b->ends_at) && $s['ends_at']->gt($b->starts_at))], $out));
    }

    /** Yönetim için çakışma denetimi: eğitmenin aktif randevusuyla (ara süresi dahil değil) çakışıyor mu. */
    public function overlaps(User $instructor, Carbon $start, Carbon $end, ?int $ignoreAppointmentId = null): bool
    {
        return Appointment::where('instructor_id', $instructor->id)->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists();
    }

    public function maxDaysAhead(): int
    {
        return max(1, (int) setting('appointments.max_days_ahead', 30));
    }

    private function lastBookableDay(): Carbon
    {
        return now()->startOfDay()->addDays($this->maxDaysAhead());
    }

    /** @return list<array{starts_at: Carbon, available: bool}> */
    private function candidates(User $instructor, Carbon $date, int $durationMinutes, ?int $ignoreAppointmentId): array
    {
        $busy = $this->busy($instructor, $date, $ignoreAppointmentId);
        $slots = [];
        foreach ($this->windows($instructor, $date) as [$from, $to, $step, $buffer]) {
            for ($t = $from->copy(); $t->copy()->addMinutes($durationMinutes)->lte($to); $t->addMinutes($step)) {
                $end = $t->copy()->addMinutes($durationMinutes);
                $free = ! $busy->contains(fn ($b) => $t->lt($b->ends_at->copy()->addMinutes($buffer)) && $end->copy()->addMinutes($buffer)->gt($b->starts_at));
                // Aynı saat birden çok pencereden gelirse boş olan kazanır
                $slots[$t->timestamp] = ['starts_at' => $t->copy(), 'available' => $free || ($slots[$t->timestamp]['available'] ?? false)];
            }
        }
        ksort($slots);

        return array_values($slots);
    }

    private function busy(User $instructor, Carbon $date, ?int $ignoreAppointmentId = null): Collection
    {
        return Appointment::where('instructor_id', $instructor->id)->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->where('starts_at', '<', $date->copy()->addDays(2))->where('ends_at', '>', $date->copy()->subDay())
            ->get(['starts_at', 'ends_at']);
    }

    /** @return list<array{0: Carbon, 1: Carbon, 2: int, 3: int}> [başlangıç, bitiş, adım dk, ara dk] */
    private function windows(User $instructor, Carbon $date): array
    {
        $exceptions = AvailabilityException::where('instructor_id', $instructor->id)->whereDate('date', $date)->get();
        if ($exceptions->contains(fn ($e) => ! $e->is_available && ! $e->start_time)) {
            return []; // tüm gün kapalı
        }

        $rules = $this->rules[$instructor->id] ??= AvailabilityRule::where('instructor_id', $instructor->id)->where('is_active', true)->get();
        $dayRules = $rules->where('weekday', $date->isoWeekday());
        $windows = $dayRules->map(fn ($r) => [$this->at($date, $r->start_time), $this->at($date, $r->end_time), (int) $r->slot_minutes, (int) $r->buffer_minutes])->values()->all();

        // Ek mesai: o günün (yoksa ilk) kuralının adımı ve arası; kural yoksa 60 dk
        $template = $dayRules->first() ?? $rules->first();
        foreach ($exceptions->where('is_available', true)->whereNotNull('start_time') as $e) {
            $windows[] = [$this->at($date, $e->start_time), $this->at($date, $e->end_time), (int) ($template->slot_minutes ?? 60), (int) ($template->buffer_minutes ?? 0)];
        }

        $blocks = $exceptions->where('is_available', false)->whereNotNull('start_time')->map(fn ($e) => [$this->at($date, $e->start_time), $this->at($date, $e->end_time)]);
        if ($blocks->isEmpty()) {
            return $windows;
        }

        // Kapalı aralıkları pencerelerden çıkar
        $result = [];
        foreach ($windows as [$from, $to, $step, $buffer]) {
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
                $result[] = [$pFrom, $pTo, $step, $buffer];
            }
        }

        return $result;
    }

    private function at(Carbon $date, string $time): Carbon
    {
        return $date->copy()->setTimeFromTimeString($time);
    }
}

<?php

namespace App\Services\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Yönetim › Danışmanlık › Takvim: haftalık/günlük ızgara. Tek eğitmen seçiliyse kural saatleri boş/dolu/kapalı
 * hücre olarak gelir; "tüm eğitmenler"de yalnız randevular listelenir.
 */
class ConsultingCalendar
{
    public function __construct(private AvailabilityService $availability) {}

    /**
     * @return array{days: Collection<int, Carbon>, times: list<string>, cells: array<string, array<string, array{type: string, items?: Collection}>>, appointments: Collection}
     */
    public function build(Carbon $from, int $dayCount, ?User $instructor, ?int $onlyInstructorId = null): array
    {
        $from = $from->copy()->startOfDay();
        $to = $from->copy()->addDays($dayCount);
        $instructorId = $instructor?->id ?? $onlyInstructorId;

        $appointments = Appointment::with(['user', 'instructor', 'credit.package', 'credit.course'])
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->where('starts_at', '>=', $from)->where('starts_at', '<', $to)
            ->when($instructorId, fn ($q) => $q->where('instructor_id', $instructorId))
            ->orderBy('starts_at')->get();

        $grids = [];
        $days = collect(range(0, $dayCount - 1))->map(fn ($i) => $from->copy()->addDays($i));
        if ($instructor) {
            foreach ($days as $d) {
                $grids[$d->format('Y-m-d')] = collect($this->availability->staffGrid($instructor, $d))->keyBy('time');
            }
        }

        // Haftalık görünümde boş hafta sonu sütunları gizlenir
        if ($dayCount > 1) {
            $days = $days->filter(fn (Carbon $d) => $d->isoWeekday() <= 5 || ($grids[$d->format('Y-m-d')] ?? collect())->isNotEmpty()
                || $appointments->contains(fn ($a) => $a->starts_at->isSameDay($d)))->values();
        }

        $times = $days->flatMap(fn (Carbon $d) => ($grids[$d->format('Y-m-d')] ?? collect())->keys())
            ->merge($appointments->map(fn ($a) => $a->starts_at->format('H:i')))
            ->unique()->sort()->values()->all();

        $now = now();
        $cells = [];
        foreach ($days as $d) {
            $key = $d->format('Y-m-d');
            $dayAppointments = $appointments->filter(fn ($a) => $a->starts_at->isSameDay($d));
            foreach ($times as $t) {
                $items = $dayAppointments->filter(fn ($a) => $a->starts_at->format('H:i') === $t)->values();
                $slot = ($grids[$key] ?? collect())->get($t);
                $cells[$key][$t] = match (true) {
                    $items->isNotEmpty() => ['type' => 'appointment', 'items' => $items],
                    ! $instructor || $slot === null => ['type' => 'closed'],
                    ! $slot['available'] => ['type' => 'busy'],
                    $slot['starts_at']->lt($now) => ['type' => 'past'],
                    default => ['type' => 'free'],
                };
            }
        }

        return ['days' => $days, 'times' => $times, 'cells' => $cells, 'appointments' => $appointments];
    }
}

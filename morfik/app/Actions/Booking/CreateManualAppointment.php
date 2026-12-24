<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\ConsultingCredit;
use App\Models\User;
use App\Services\Booking\AvailabilityService;
use App\Services\Meeting\MeetingManager;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Yönetimden elle randevu. Müsaitlik kuralı dışındaki saat de girilebilir; yalnız eğitmenin başka randevusuyla
 * çakışma engellenir. Hak seçilirse ondan bir düşülür; seçilmezse haksız kayıt (telafi/ücretsiz görüşme).
 */
class CreateManualAppointment
{
    public function __construct(private AvailabilityService $availability) {}

    /** @param  array{mode?: string, location?: ?string, meeting_url?: ?string, notes?: ?string}  $options */
    public function handle(User $student, User $instructor, Carbon $start, int $minutes, User $by, ?int $creditId = null, array $options = []): Appointment
    {
        if (! $instructor->hasAnyRole(['egitmen', 'yonetici'])) {
            throw new InvalidArgumentException(__('Geçersiz eğitmen.'));
        }
        $end = $start->copy()->addMinutes(max(15, $minutes));
        if ($this->availability->overlaps($instructor, $start, $end)) {
            throw new InvalidArgumentException(__('Bu saatte eğitmenin başka bir randevusu var.'));
        }
        $mode = ($options['mode'] ?? 'online') === 'in_person' ? 'in_person' : 'online';

        try {
            $appointment = DB::transaction(function () use ($student, $instructor, $start, $end, $by, $creditId, $mode, $options) {
                $credit = null;
                if ($creditId) {
                    $credit = ConsultingCredit::where('user_id', $student->id)->whereKey($creditId)->lockForUpdate()->first();
                    if (! $credit || $credit->remaining < 1 || ($credit->expires_at && $credit->expires_at->lt($start))) {
                        throw new InvalidArgumentException(__('Seçilen pakette kullanılabilir görüşme hakkı yok.'));
                    }
                    $credit->decrement('remaining');
                }

                return Appointment::create([
                    'user_id' => $student->id, 'instructor_id' => $instructor->id, 'consulting_credit_id' => $credit?->id, 'created_by' => $by->id,
                    'starts_at' => $start, 'ends_at' => $end, 'status' => AppointmentStatus::Scheduled,
                    'mode' => $mode, 'location' => $mode === 'in_person' ? ($options['location'] ?? null) : null,
                    'meeting_url' => $mode === 'online' && filled($options['meeting_url'] ?? null) ? $options['meeting_url'] : null,
                    'meeting_provider' => $mode === 'online' && filled($options['meeting_url'] ?? null) ? 'manual' : null,
                    'notes' => $options['notes'] ?? null,
                ]);
            });
        } catch (QueryException) {
            throw new InvalidArgumentException(__('Bu saat az önce başkası tarafından alındı.'));
        }

        if ($mode === 'online' && ! $appointment->meeting_url) {
            $meeting = MeetingManager::provider()->create($appointment);
            $appointment->update(['meeting_provider' => MeetingManager::name(), 'meeting_url' => $meeting['url'], 'meeting_external_id' => $meeting['external_id']]);
        }

        event(new \App\Events\AppointmentBooked($appointment));

        return $appointment;
    }
}

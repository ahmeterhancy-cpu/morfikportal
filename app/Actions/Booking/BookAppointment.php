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

/** Görüşme hakkı kullanarak randevu alır. Çift kayıt DB'de `slot_key` tekilliğiyle engellenir. */
class BookAppointment
{
    public function __construct(private AvailabilityService $availability) {}

    public function handle(User $user, ConsultingCredit $credit, User $instructor, Carbon $start): Appointment
    {
        if (! feature('appointments')) {
            throw new InvalidArgumentException(__('Randevu alma şu an kapalı.'));
        }
        if ($credit->user_id !== $user->id) {
            throw new InvalidArgumentException(__('Bu görüşme hakkı size ait değil.'));
        }
        if (! $instructor->hasAnyRole(['egitmen', 'yonetici'])) {
            throw new InvalidArgumentException(__('Geçersiz eğitmen.'));
        }

        $duration = (int) $credit->package->duration_minutes;
        if (! $this->availability->isAvailable($instructor, $start, $duration)) {
            throw new InvalidArgumentException(__('Seçtiğiniz saat artık müsait değil. Lütfen başka bir saat seçin.'));
        }

        try {
            $appointment = DB::transaction(function () use ($user, $credit, $instructor, $start, $duration) {
                $locked = ConsultingCredit::whereKey($credit->id)->lockForUpdate()->firstOrFail();
                if ($locked->remaining < 1) {
                    throw new InvalidArgumentException(__('Görüşme hakkınız kalmadı.'));
                }
                if ($locked->expires_at && $locked->expires_at->lt($start)) {
                    throw new InvalidArgumentException(__('Görüşme hakkınızın süresi bu tarihten önce dolacak.'));
                }

                $locked->decrement('remaining');

                return Appointment::create([
                    'user_id' => $user->id, 'instructor_id' => $instructor->id, 'consulting_credit_id' => $locked->id,
                    'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes($duration), 'status' => AppointmentStatus::Scheduled,
                ]);
            });
        } catch (QueryException) {
            throw new InvalidArgumentException(__('Bu saat az önce başkası tarafından alındı. Lütfen başka bir saat seçin.'));
        }

        // Toplantı bağlantısı (Zoom yapılandırılmışsa otomatik; hata randevuyu bozmaz)
        $meeting = MeetingManager::provider()->create($appointment);
        $appointment->update(['meeting_provider' => MeetingManager::name(), 'meeting_url' => $meeting['url'], 'meeting_external_id' => $meeting['external_id']]);

        event(new \App\Events\AppointmentBooked($appointment));

        return $appointment;
    }
}

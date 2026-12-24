<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Services\Booking\AvailabilityService;
use App\Services\Meeting\MeetingManager;
use App\Services\Messaging\Notifier;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Randevuyu yeni saate taşır (aynı kayıt; hak değişmez, hatırlatma yeniden gönderilir).
 * Öğrenci: iptal süresinden önce, `appointments.student_reschedule_limit` kez ve yalnız boş saatlere.
 * Yönetim: süre sınırı yok, kural dışı saat serbest; yalnız eğitmenin başka randevusuyla çakışma engellenir.
 */
class RescheduleAppointment
{
    public function __construct(private AvailabilityService $availability) {}

    public function handle(Appointment $appointment, Carbon $start, bool $byStudent = true, ?int $minutes = null): Appointment
    {
        if ($appointment->status !== AppointmentStatus::Scheduled) {
            throw new InvalidArgumentException(__('Yalnız planlanmış randevu ertelenebilir.'));
        }
        if ($start->equalTo($appointment->starts_at) && ($minutes === null || $minutes === $appointment->durationMinutes())) {
            throw new InvalidArgumentException(__('Yeni saat mevcut randevuyla aynı.'));
        }
        $instructor = $appointment->instructor;
        $duration = $minutes ?? $appointment->durationMinutes();

        if ($byStudent) {
            if ((int) setting('appointments.student_reschedule_limit', 1) < 1) {
                throw new InvalidArgumentException(__('Randevu erteleme kapalı. Gerekirse iptal edip yeni randevu alın.'));
            }
            if (! $appointment->canBeRescheduledByStudent()) {
                throw new InvalidArgumentException($appointment->reschedule_count >= (int) setting('appointments.student_reschedule_limit', 1)
                    ? __('Bu randevu için erteleme hakkınızı kullandınız.')
                    : __('Başlangıca :h saatten az kaldığı için randevu ertelenemez.', ['h' => setting('appointments.cancel_hours', 24)]));
            }
            if (! $this->availability->isAvailable($instructor, $start, $duration, $appointment->id)) {
                throw new InvalidArgumentException(__('Seçtiğiniz saat artık müsait değil. Lütfen başka bir saat seçin.'));
            }
            $credit = $appointment->credit;
            if ($credit?->expires_at && $credit->expires_at->lt($start)) {
                throw new InvalidArgumentException(__('Görüşme hakkınızın süresi bu tarihten önce dolacak.'));
            }
        } elseif ($this->availability->overlaps($instructor, $start, $start->copy()->addMinutes($duration), $appointment->id)) {
            throw new InvalidArgumentException(__('Bu saatte eğitmenin başka bir randevusu var.'));
        }

        try {
            $appointment->update([
                'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes($duration), 'reminded_at' => null, 'rescheduled_at' => now(),
                'reschedule_count' => (int) $appointment->reschedule_count + ($byStudent ? 1 : 0),
            ]);
        } catch (QueryException) {
            $appointment->refresh();
            throw new InvalidArgumentException(__('Bu saat az önce başkası tarafından alındı. Lütfen başka bir saat seçin.'));
        }

        // Otomatik oluşturulmuş (Zoom) toplantı eski saatte kalmasın
        if ($appointment->mode !== 'in_person' && $appointment->meeting_provider === 'zoom') {
            $provider = MeetingManager::provider();
            $provider->cancel($appointment);
            $meeting = $provider->create($appointment);
            $appointment->update(['meeting_provider' => MeetingManager::name(), 'meeting_url' => $meeting['url'], 'meeting_external_id' => $meeting['external_id']]);
        }

        app(Notifier::class)->appointmentRescheduled($appointment);

        return $appointment;
    }
}

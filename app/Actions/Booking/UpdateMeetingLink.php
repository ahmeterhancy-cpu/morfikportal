<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Services\Meeting\MeetingManager;
use App\Services\Messaging\Notifier;
use InvalidArgumentException;

/**
 * Görüşme bağlantısı: elle girilen adres ya da MeetingProvider ile yeniden oluşturma (Zoom yapılandırılmamışsa
 * ayarlardaki varsayılan bağlantı). Bağlantı değişince öğrenciye bir kez bildirilir.
 */
class UpdateMeetingLink
{
    public function handle(Appointment $appointment, ?string $url = null, bool $notify = true): Appointment
    {
        if ($appointment->status !== AppointmentStatus::Scheduled) {
            throw new InvalidArgumentException(__('Yalnız planlanmış randevunun bağlantısı değiştirilir.'));
        }
        if ($appointment->mode === 'in_person') {
            throw new InvalidArgumentException(__('Yüz yüze görüşmede toplantı bağlantısı kullanılmaz.'));
        }
        $before = $appointment->meeting_url;

        if (filled($url)) {
            $appointment->update(['meeting_provider' => 'manual', 'meeting_url' => $url, 'meeting_external_id' => null]);
        } else {
            $provider = MeetingManager::provider();
            $provider->cancel($appointment);
            $meeting = $provider->create($appointment);
            if (! $meeting['url']) {
                throw new InvalidArgumentException(__('Bağlantı oluşturulamadı. Bağlantıyı elle girin ya da Ayarlar’da varsayılan görüşme bağlantısı tanımlayın.'));
            }
            $appointment->update(['meeting_provider' => MeetingManager::name(), 'meeting_url' => $meeting['url'], 'meeting_external_id' => $meeting['external_id']]);
        }

        if ($notify && $appointment->meeting_url !== $before) {
            app(Notifier::class)->appointmentLinkReady($appointment);
        }

        return $appointment;
    }
}

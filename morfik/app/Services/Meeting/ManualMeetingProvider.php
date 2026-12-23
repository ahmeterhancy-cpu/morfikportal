<?php

namespace App\Services\Meeting;

use App\Contracts\MeetingProvider;
use App\Models\Appointment;

/** Zoom yokken: ayarlardaki varsayılan görüşme bağlantısı (appointments.default_meeting_url) veya yönetimin elle gireceği bağlantı. */
class ManualMeetingProvider implements MeetingProvider
{
    public function create(Appointment $appointment): array
    {
        $url = setting('appointments.default_meeting_url');

        return ['url' => filled($url) ? (string) $url : null, 'external_id' => null];
    }

    public function cancel(Appointment $appointment): void {}
}

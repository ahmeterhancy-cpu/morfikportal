<?php

namespace App\Contracts;

use App\Models\Appointment;

interface MeetingProvider
{
    /** @return array{url: ?string, external_id: ?string} Toplantı oluşturulamazsa url null (yönetim elle girer). */
    public function create(Appointment $appointment): array;

    public function cancel(Appointment $appointment): void;
}

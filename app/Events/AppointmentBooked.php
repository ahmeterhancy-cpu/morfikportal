<?php

namespace App\Events;

use App\Models\Appointment;
use Illuminate\Foundation\Events\Dispatchable;

/** Randevu alındı (onay e-postası/WhatsApp Faz 12'de bu olaya bağlanır). */
class AppointmentBooked
{
    use Dispatchable;

    public function __construct(public Appointment $appointment) {}
}

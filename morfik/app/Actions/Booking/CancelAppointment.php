<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Services\Meeting\MeetingManager;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelAppointment
{
    /**
     * @param  bool  $forceRefund  yönetici iptali: süreye bakmadan hak iade edilir
     * @return 'refunded'|'forfeited'
     */
    public function handle(Appointment $appointment, bool $forceRefund = false): string
    {
        if ($appointment->status !== AppointmentStatus::Scheduled) {
            throw new InvalidArgumentException(__('Bu randevu iptal edilemez.'));
        }

        $early = $appointment->starts_at->gte(now()->addHours((int) setting('appointments.cancel_hours', 24)));
        $refund = $forceRefund || $early;

        DB::transaction(function () use ($appointment, $refund) {
            $appointment->update(['status' => AppointmentStatus::Cancelled]);
            if ($refund && $appointment->consulting_credit_id) {
                $credit = \App\Models\ConsultingCredit::whereKey($appointment->consulting_credit_id)->lockForUpdate()->first();
                if ($credit && $credit->remaining < $credit->total) {
                    $credit->increment('remaining');
                }
            }
        });

        MeetingManager::provider()->cancel($appointment);

        return $refund ? 'refunded' : 'forfeited';
    }
}

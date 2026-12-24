<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Meeting\MeetingManager;
use App\Services\Messaging\Notifier;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelAppointment
{
    /**
     * @param  bool  $forceRefund  yönetici iptali: süreye bakmadan hak iade edilir
     * @param  ?User  $by  iptal eden (iz için); öğrenci dışındaki iptalde öğrenciye bildirim gider
     * @return 'refunded'|'forfeited'
     */
    public function handle(Appointment $appointment, bool $forceRefund = false, ?User $by = null): string
    {
        if ($appointment->status !== AppointmentStatus::Scheduled) {
            throw new InvalidArgumentException(__('Bu randevu iptal edilemez.'));
        }

        $early = $appointment->starts_at->gte(now()->addHours((int) setting('appointments.cancel_hours', 24)));
        $refund = $forceRefund || $early;

        DB::transaction(function () use ($appointment, $refund, $by) {
            $appointment->update(['status' => AppointmentStatus::Cancelled, 'cancelled_at' => now(), 'cancelled_by' => $by?->id]);
            if ($refund && $appointment->consulting_credit_id) {
                $credit = \App\Models\ConsultingCredit::whereKey($appointment->consulting_credit_id)->lockForUpdate()->first();
                if ($credit && $credit->remaining < $credit->total) {
                    $credit->increment('remaining');
                }
            }
        });

        MeetingManager::provider()->cancel($appointment);

        if ($by && $by->id !== $appointment->user_id) {
            app(Notifier::class)->appointmentCancelled($appointment, $refund);
        }

        return $refund ? 'refunded' : 'forfeited';
    }
}

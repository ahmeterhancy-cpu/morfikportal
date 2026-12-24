<?php

namespace App\Actions\Events;

use App\Actions\Certificates\IssueCertificate;
use App\Enums\TicketStatus;
use App\Models\Attendance;
use App\Models\EventSessionDay;
use App\Models\Ticket;
use Illuminate\Database\UniqueConstraintViolationException;
use InvalidArgumentException;

/**
 * Gün bazlı yoklama. Aynı gün ikinci giriş kayıt açmaz. İlk girişte bilet "kullanıldı" olur;
 * katıldığı gün sayısı oturum eşiğine (min_attendance_days, boş = tüm günler) ulaşınca sertifika verilir.
 */
class CheckInTicket
{
    public function __construct(private IssueCertificate $certificates) {}

    /** @return bool true: yeni giriş; false: bu gün için zaten giriş vardı */
    public function checkIn(Ticket $ticket, EventSessionDay $day, int $by): bool
    {
        $this->guard($ticket, $day);

        $created = false;
        if (! $ticket->attendances()->where('event_session_day_id', $day->id)->exists()) {
            try {
                Attendance::create(['ticket_id' => $ticket->id, 'event_session_day_id' => $day->id, 'checked_in_at' => now(), 'checked_by' => $by]);
                $created = true;
            } catch (UniqueConstraintViolationException) {
                // eşzamanlı ikinci okutma
            }
        }

        if ($ticket->status !== TicketStatus::Used) {
            $ticket->update(['status' => TicketStatus::Used]);
        }
        $this->maybeCertify($ticket);

        return $created;
    }

    public function undo(Ticket $ticket, EventSessionDay $day): void
    {
        $this->guard($ticket, $day, allowCancelled: true);
        $ticket->attendances()->where('event_session_day_id', $day->id)->delete();

        if ($ticket->status === TicketStatus::Used && ! $ticket->attendances()->exists()) {
            $ticket->update(['status' => TicketStatus::Valid]);
        }
    }

    /** @return bool true: artık girişli */
    public function toggle(Ticket $ticket, EventSessionDay $day, int $by): bool
    {
        if ($ticket->attendances()->where('event_session_day_id', $day->id)->exists()) {
            $this->undo($ticket, $day);

            return false;
        }
        $this->checkIn($ticket, $day, $by);

        return true;
    }

    /** Katıldığı gün sayısı (yalnız bu oturumun günleri). */
    public function attendedDays(Ticket $ticket): int
    {
        return $ticket->attendances()->whereNotNull('event_session_day_id')->distinct()->count('event_session_day_id');
    }

    public function meetsThreshold(Ticket $ticket): bool
    {
        $session = $ticket->session->loadMissing('days');

        return $this->attendedDays($ticket) >= $session->requiredAttendanceDays();
    }

    private function maybeCertify(Ticket $ticket): void
    {
        if ($this->meetsThreshold($ticket)) {
            $ticket->loadMissing(['user', 'session.course']);
            $this->certificates->handle($ticket->user, $ticket->session->course); // idempotent
        }
    }

    private function guard(Ticket $ticket, EventSessionDay $day, bool $allowCancelled = false): void
    {
        if ($day->course_session_id !== $ticket->course_session_id) {
            throw new InvalidArgumentException(__('Seçilen gün bu biletin oturumuna ait değil.'));
        }
        if (! $allowCancelled && $ticket->status === TicketStatus::Cancelled) {
            throw new InvalidArgumentException(__('Bu bilet iptal edilmiş.'));
        }
    }
}

<?php

namespace App\Actions\Events;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\Events\WaitlistService;

/** Bileti iptal eder (iade ayrıca elle yapılır) ve boşalan yeri bekleme listesindeki sıradakine teklif eder. */
class CancelTicket
{
    public function __construct(private WaitlistService $waitlist) {}

    public function handle(Ticket $ticket): void
    {
        if ($ticket->status === TicketStatus::Cancelled) {
            return;
        }
        $ticket->update(['status' => TicketStatus::Cancelled]);
        $this->waitlist->offerNext($ticket->session);
    }
}

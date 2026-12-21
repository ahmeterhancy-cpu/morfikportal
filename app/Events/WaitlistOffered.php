<?php

namespace App\Events;

use App\Models\Waitlist;
use Illuminate\Foundation\Events\Dispatchable;

/** Bekleme listesinden yer teklif edildi (e-posta/WhatsApp Faz 12'de bu olaya bağlanır). */
class WaitlistOffered
{
    use Dispatchable;

    public function __construct(public Waitlist $waitlist) {}
}

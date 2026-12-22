<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\Events\TicketQr;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $tickets = $request->user()->tickets()->with(['session.course'])->where('status', '!=', 'cancelled')->get()->sortBy('session.starts_at')->values();
        $waitlist = \App\Models\Waitlist::where('user_id', $request->user()->id)->with('session.course')->whereIn('status', ['waiting', 'offered'])->get();

        return view('panel.tickets', ['tickets' => $tickets, 'waitlist' => $waitlist]);
    }

    public function qr(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);

        return response(TicketQr::svg($ticket), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, max-age=3600']);
    }

    /** Takvime ekle (.ics). */
    public function calendar(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);
        $s = $ticket->session->loadMissing('course');
        $fmt = fn ($d) => $d->copy()->utc()->format('Ymd\THis\Z');
        $esc = fn ($t) => addcslashes((string) $t, ",;\\");

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Morfik Portal//TR', 'BEGIN:VEVENT',
            'UID:ticket-'.$ticket->code.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.$fmt(now()), 'DTSTART:'.$fmt($s->starts_at), 'DTEND:'.$fmt($s->ends_at),
            'SUMMARY:'.$esc($s->course->title), 'LOCATION:'.$esc($s->isOnline() ? __('Canlı online (bağlantı Panelim › Biletlerim\'de)') : ($s->venue ?: $s->course->location)), 'END:VEVENT', 'END:VCALENDAR',
        ])."\r\n";

        return response($ics, 200, ['Content-Type' => 'text/calendar; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="etkinlik.ics"']);
    }
}

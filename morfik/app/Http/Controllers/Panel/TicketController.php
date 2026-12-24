<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\Waitlist;
use App\Services\Events\TicketQr;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $tickets = $request->user()->tickets()->with(['session.course' => fn ($q) => $q->withTrashed(), 'session.days', 'attendances'])->where('status', '!=', 'cancelled')->get()->sortBy('session.starts_at')->values();
        $waitlist = Waitlist::where('user_id', $request->user()->id)->whereHas('session.course')->with('session.course')->whereIn('status', ['waiting', 'offered'])->get();

        return view('panel.tickets', ['tickets' => $tickets, 'waitlist' => $waitlist]);
    }

    public function qr(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);

        return response(TicketQr::svg($ticket), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, max-age=3600']);
    }

    /** Takvime ekle (.ics): oturumun her günü ayrı VEVENT. */
    public function calendar(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);
        $s = $ticket->session->loadMissing('course', 'days');
        $fmt = fn ($d) => $d->copy()->utc()->format('Ymd\THis\Z');
        $esc = fn ($t) => addcslashes((string) $t, ',;\\');
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $location = $s->isOnline() ? __('Canlı online (bağlantı Panelim › Biletlerim\'de)') : ($s->venue ?: $s->course->location);
        $days = $s->days->isNotEmpty() ? $s->days : collect([(object) ['id' => null, 'starts_at' => $s->starts_at, 'ends_at' => $s->ends_at]]);
        $multi = $days->count() > 1;

        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Morfik Portal//TR', 'CALSCALE:GREGORIAN'];
        foreach ($days->values() as $i => $day) {
            array_push($lines, 'BEGIN:VEVENT',
                'UID:ticket-'.$ticket->code.($multi ? '-'.($i + 1) : '').'@'.$host,
                'DTSTAMP:'.$fmt(now()), 'DTSTART:'.$fmt($day->starts_at), 'DTEND:'.$fmt($day->ends_at),
                'SUMMARY:'.$esc($s->course->title.($multi ? ' ('.__(':n/:t. gün', ['n' => $i + 1, 't' => $days->count()]).')' : '')),
                'LOCATION:'.$esc($location), 'END:VEVENT');
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="etkinlik.ics"']);
    }
}

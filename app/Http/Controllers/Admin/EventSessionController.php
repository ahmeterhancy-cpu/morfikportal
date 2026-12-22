<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Events\CancelTicket;
use App\Enums\EventSessionStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Ticket;
use App\Services\Events\WaitlistService;
use App\Support\Money;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventSessionController extends Controller
{
    public function index(Course $course)
    {
        $this->authorize('attend', $course);
        abort_unless($course->type->value === 'in_person', 404);

        return view('admin.events.sessions', ['course' => $course, 'sessions' => $course->sessions()->withCount(['tickets as sold_count' => fn ($q) => $q->where('status', '!=', 'cancelled'), 'waitlists as waiting_count' => fn ($q) => $q->where('status', 'waiting')])->orderBy('starts_at')->get()]);
    }

    public function store(Request $request, Course $course, WaitlistService $waitlist)
    {
        $this->authorize('update', $course);
        $session = $course->sessions()->create($this->data($request));
        $waitlist->offerNext($session);

        return back()->with('status', __('Oturum eklendi.'));
    }

    public function update(Request $request, CourseSession $session, WaitlistService $waitlist)
    {
        $this->authorize('update', $session->course);
        $session->update($this->data($request));
        $waitlist->offerNext($session->fresh()); // kontenjan artırıldıysa bekleyenlere yer açılır

        return back()->with('status', __('Kaydedildi.'));
    }

    /** Bileti olan oturum silinmez, iptal edilir; boş oturum silinir. */
    public function destroy(CourseSession $session)
    {
        $this->authorize('update', $session->course);

        if ($session->tickets()->exists()) {
            $session->update(['status' => EventSessionStatus::Cancelled]);
            $message = __('Oturum iptal edildi (biletler korunur; iadeleri siparişlerden yapın).');
        } else {
            $session->delete();
            $message = __('Oturum silindi.');
        }

        return back()->with('status', $message);
    }

    public function show(CourseSession $session)
    {
        $course = $session->course;
        $this->authorize('attend', $course);

        return view('admin.events.session', [
            'session' => $session, 'course' => $course,
            'tickets' => $session->tickets()->with(['user', 'attendance'])->orderBy('id')->get(),
            'waitlist' => $session->waitlists()->with('user')->whereIn('status', ['waiting', 'offered'])->orderBy('created_at')->get(),
        ]);
    }

    public function checkIn(Request $request, Ticket $ticket)
    {
        $this->authorize('attend', $ticket->session->course);
        $this->markAttended($ticket, $request->user()->id);

        return back()->with('status', __(':name giriş yaptı.', ['name' => $ticket->user->name]));
    }

    public function undoCheckIn(Ticket $ticket)
    {
        $this->authorize('attend', $ticket->session->course);
        $ticket->attendance()?->delete();
        $ticket->update(['status' => TicketStatus::Valid]);

        return back()->with('status', __('Giriş geri alındı.'));
    }

    public function cancelTicket(Ticket $ticket, CancelTicket $cancel)
    {
        $this->authorize('update', $ticket->session->course);
        $cancel->handle($ticket);

        return back()->with('status', __('Bilet iptal edildi; sıradaki bekleyene yer teklif edildi.'));
    }

    /** QR okutulunca açılan sayfa: bilet bilgisi + giriş düğmesi. */
    public function lookup(string $code)
    {
        $ticket = Ticket::with(['user', 'session.course', 'attendance'])->where('code', strtoupper($code))->firstOrFail();
        $this->authorize('attend', $ticket->session->course);

        return view('admin.events.ticket', ['ticket' => $ticket]);
    }

    public function export(CourseSession $session): StreamedResponse
    {
        $this->authorize('attend', $session->course);
        $rows = $session->tickets()->with(['user', 'attendance'])->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $writer = new CsvWriter;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(['Ad soyad', 'E-posta', 'Telefon', 'Bilet', 'Durum', 'Giriş']));
            foreach ($rows as $t) {
                $writer->addRow(Row::fromValues([$t->user->name, $t->user->email, $t->user->phone, $t->code, $t->status->label(), $t->attendance?->checked_in_at?->format('d.m.Y H:i')]));
            }
            $writer->close();
        }, 'katilimcilar-'.$session->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function markAttended(Ticket $ticket, int $by): void
    {
        abort_if($ticket->status === TicketStatus::Cancelled, 422, __('Bu bilet iptal edilmiş.'));
        Attendance::firstOrCreate(['ticket_id' => $ticket->id], ['checked_in_at' => now(), 'checked_by' => $by]);
        $ticket->update(['status' => TicketStatus::Used]);
        // Etkinliğe katılan öğrenciye (kurs sertifika veriyorsa) sertifika
        app(\App\Actions\Certificates\IssueCertificate::class)->handle($ticket->user, $ticket->session->course);
    }

    public function lookupCheckIn(Request $request, string $code)
    {
        $ticket = Ticket::with('session.course', 'user')->where('code', strtoupper($code))->firstOrFail();
        $this->authorize('attend', $ticket->session->course);
        $this->markAttended($ticket, $request->user()->id);

        return redirect('/yonetim/bilet/'.$ticket->code)->with('status', __(':name giriş yaptı.', ['name' => $ticket->user->name]));
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'venue' => ['nullable', 'string', 'max:200'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'price' => ['nullable', 'string', 'max:20'],
            'meeting_url' => ['nullable', 'url:https,http', 'max:255'],
        ], [], ['starts_at' => 'başlangıç', 'ends_at' => 'bitiş', 'capacity' => 'kontenjan', 'meeting_url' => 'toplantı bağlantısı']);

        return [
            'title' => $data['title'] ?? null,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'venue' => $data['venue'] ?? null,
            'meeting_url' => $data['meeting_url'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'price' => filled($data['price'] ?? null) ? Money::parse($data['price']) : null,
            'waitlist_enabled' => $request->boolean('waitlist_enabled'),
        ];
    }
}

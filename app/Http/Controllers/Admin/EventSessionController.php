<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Events\CancelTicket;
use App\Actions\Events\CheckInTicket;
use App\Enums\EventSessionStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventSessionRequest;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\EventSessionDay;
use App\Models\Ticket;
use App\Services\Events\SessionDays;
use App\Services\Events\WaitlistService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventSessionController extends Controller
{
    public function index(Course $course)
    {
        $this->authorize('attend', $course);
        abort_unless($course->type->value === 'in_person', 404);

        return view('admin.events.sessions', ['course' => $course, 'sessions' => $course->sessions()->with(['days' => fn ($q) => $q->withCount('attendances')])->withCount(['tickets as sold_count' => fn ($q) => $q->where('status', '!=', 'cancelled'), 'waitlists as waiting_count' => fn ($q) => $q->where('status', 'waiting')])->orderBy('starts_at')->get()]);
    }

    public function store(EventSessionRequest $request, Course $course, WaitlistService $waitlist, SessionDays $days)
    {
        $session = $course->sessions()->create($request->sessionData());
        $days->sync($session, $request->dayRows($session->days()->value('id')));
        $waitlist->offerNext($session);

        return back()->with('status', __('Oturum eklendi.'));
    }

    public function update(EventSessionRequest $request, CourseSession $session, WaitlistService $waitlist, SessionDays $days)
    {
        $rows = $request->dayRows($session->days()->value('id'));
        $session->update($request->sessionData());
        $days->sync($session, $rows);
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
        $session->load('days');

        return view('admin.events.session', [
            'session' => $session, 'course' => $course, 'day' => $session->defaultCheckInDay(),
            'tickets' => $session->tickets()->with(['user', 'attendances'])->orderBy('id')->get(),
            'waitlist' => $session->waitlists()->with('user')->whereIn('status', ['waiting', 'offered'])->orderBy('created_at')->get(),
        ]);
    }

    public function checkIn(Request $request, Ticket $ticket, CheckInTicket $action)
    {
        $this->authorize('attend', $ticket->session->course);
        $created = $this->markAttended($ticket, $this->resolveDay($request, $ticket), $request->user()->id, $action);

        return back()->with('status', $created ? __(':name giriş yaptı.', ['name' => $ticket->user->name]) : __(':name için bu gün giriş zaten yapılmış.', ['name' => $ticket->user->name]));
    }

    public function undoCheckIn(Request $request, Ticket $ticket, CheckInTicket $action)
    {
        $this->authorize('attend', $ticket->session->course);
        $day = $this->resolveDay($request, $ticket, required: false)
            ?? $ticket->attendances()->with('day')->latest('checked_in_at')->first()?->day;
        if ($day) {
            $action->undo($ticket, $day);
        }

        return back()->with('status', __('Giriş geri alındı.'));
    }

    public function cancelTicket(Ticket $ticket, CancelTicket $cancel)
    {
        $this->authorize('update', $ticket->session->course);
        $cancel->handle($ticket);

        return back()->with('status', __('Bilet iptal edildi; sıradaki bekleyene yer teklif edildi.'));
    }

    /** QR okutulunca açılan sayfa: bilet bilgisi, günler, bugünün günü için giriş düğmesi. */
    public function lookup(string $code, CheckInTicket $action)
    {
        $ticket = Ticket::with(['user', 'session.course', 'session.days', 'attendances'])->where('code', strtoupper($code))->firstOrFail();
        $this->authorize('attend', $ticket->session->course);

        return view('admin.events.ticket', [
            'ticket' => $ticket, 'session' => $ticket->session, 'day' => $ticket->session->defaultCheckInDay(),
            'byDay' => $ticket->attendances->keyBy('event_session_day_id'), 'attended' => $action->attendedDays($ticket),
        ]);
    }

    public function lookupCheckIn(Request $request, string $code, CheckInTicket $action)
    {
        $ticket = Ticket::with('session.course', 'session.days', 'user')->where('code', strtoupper($code))->firstOrFail();
        $this->authorize('attend', $ticket->session->course);
        $created = $this->markAttended($ticket, $this->resolveDay($request, $ticket), $request->user()->id, $action);

        return redirect('/yonetim/bilet/'.$ticket->code)->with('status', $created ? __(':name giriş yaptı.', ['name' => $ticket->user->name]) : __(':name için bu gün giriş zaten yapılmış.', ['name' => $ticket->user->name]));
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

    private function markAttended(Ticket $ticket, EventSessionDay $day, int $by, CheckInTicket $action): bool
    {
        abort_if($ticket->status === TicketStatus::Cancelled, 422, __('Bu bilet iptal edilmiş.'));

        try {
            return $action->checkIn($ticket, $day, $by);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }
    }

    /** `gun` parametresi (oturumun günü) ya da varsayılan gün: bugün / tek gün. */
    private function resolveDay(Request $request, Ticket $ticket, bool $required = true): ?EventSessionDay
    {
        $session = $ticket->session->loadMissing('days');
        if ($request->filled('gun')) {
            return $session->days->firstWhere('id', $request->integer('gun')) ?? abort(422, __('Seçilen gün bu oturuma ait değil.'));
        }
        $day = $session->defaultCheckInDay();
        abort_if($required && ! $day, 422, __('Bugün bu oturumun günü değil; yoklama için gün seçin.'));

        return $day;
    }
}

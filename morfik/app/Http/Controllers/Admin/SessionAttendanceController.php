<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Events\CheckInTicket;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\CourseSession;
use App\Models\EventSessionDay;
use App\Models\Ticket;
use Illuminate\Http\Request;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Yoklama ekranı (mobil uyumlu): gün seç, katılımcıları işaretle, ara, sayılar; gün bazlı CSV. */
class SessionAttendanceController extends Controller
{
    public function index(Request $request, CourseSession $session, CheckInTicket $action)
    {
        $this->authorize('attend', $session->course);
        $session->load('days', 'course');
        $day = $this->day($request, $session);

        $tickets = $session->tickets()->with(['user', 'attendances'])->where('status', '!=', TicketStatus::Cancelled->value)->get()
            ->sortBy(fn ($t) => mb_strtolower($t->user->name))->values();
        $present = $tickets->filter(fn ($t) => $t->attendances->contains('event_session_day_id', $day->id))->count();
        $perDay = $session->days->mapWithKeys(fn ($d) => [$d->id => $tickets->filter(fn ($t) => $t->attendances->contains('event_session_day_id', $d->id))->count()]);
        $required = $session->requiredAttendanceDays();

        return view('admin.sessions.attendance', [
            'session' => $session, 'course' => $session->course, 'day' => $day, 'tickets' => $tickets,
            'present' => $present, 'perDay' => $perDay, 'required' => $required,
            'eligible' => $tickets->filter(fn ($t) => $t->attendances->pluck('event_session_day_id')->unique()->count() >= $required)->count(),
        ]);
    }

    /** İşaretle / kaldır. JSON isteğe {present, count} döner. */
    public function toggle(Request $request, CourseSession $session, CheckInTicket $action)
    {
        $this->authorize('attend', $session->course);
        $data = $request->validate(['ticket_id' => ['required', 'integer'], 'gun' => ['required', 'integer']]);
        $ticket = Ticket::where('course_session_id', $session->id)->findOrFail($data['ticket_id']);
        $day = EventSessionDay::where('course_session_id', $session->id)->findOrFail($data['gun']);
        abort_if($ticket->status === TicketStatus::Cancelled, 422, __('Bu bilet iptal edilmiş.'));

        try {
            $present = $action->toggle($ticket, $day, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json(['present' => $present, 'count' => $day->attendances()->whereHas('ticket', fn ($q) => $q->where('status', '!=', TicketStatus::Cancelled->value))->count()]);
        }

        return redirect()->route('admin.sessions.attendance', [$session, 'gun' => $day->id])
            ->with('status', $present ? __(':name giriş yaptı.', ['name' => $ticket->user->name]) : __('Giriş geri alındı.'));
    }

    /** Gün bazlı yoklama CSV'si: her gün bir sütun (giriş saati), katıldığı gün ve sertifika şartı. */
    public function export(CourseSession $session): StreamedResponse
    {
        $this->authorize('attend', $session->course);
        $session->load('days');
        $days = $session->days;
        $required = $session->requiredAttendanceDays();
        $tickets = $session->tickets()->with(['user', 'attendances'])->orderBy('id')->get();

        return response()->streamDownload(function () use ($days, $tickets, $required) {
            $writer = new CsvWriter;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(array_merge(['Ad soyad', 'E-posta', 'Telefon', 'Bilet', 'Durum'], $days->map(fn ($d, $i) => $d->displayLabel($i + 1).' ('.$d->starts_at->format('d.m.Y').')')->all(), ['Katıldığı gün', 'Sertifika şartı'])));
            foreach ($tickets as $t) {
                $byDay = $t->attendances->keyBy('event_session_day_id');
                $count = $days->filter(fn ($d) => $byDay->has($d->id))->count();
                $writer->addRow(Row::fromValues(array_merge(
                    [$t->user->name, $t->user->email, $t->user->phone, $t->code, $t->status->label()],
                    $days->map(fn ($d) => $byDay->get($d->id)?->checked_in_at?->format('H:i') ?? '')->all(),
                    [$count.'/'.$days->count(), $count >= $required ? 'Evet' : 'Hayır'],
                )));
            }
            $writer->close();
        }, 'yoklama-'.$session->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** ?gun= seçili gün; yoksa bugün, yoksa sıradaki gün, yoksa son gün. */
    private function day(Request $request, CourseSession $session): EventSessionDay
    {
        $days = $session->days;
        abort_if($days->isEmpty(), 404);

        return ($request->filled('gun') ? $days->firstWhere('id', $request->integer('gun')) : null)
            ?? $days->first(fn ($d) => $d->isToday())
            ?? $days->first(fn ($d) => $d->ends_at->isFuture())
            ?? $days->last();
    }
}

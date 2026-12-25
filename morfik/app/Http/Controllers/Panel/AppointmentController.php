<?php

namespace App\Http\Controllers\Panel;

use App\Actions\Booking\BookAppointment;
use App\Actions\Booking\CancelAppointment;
use App\Actions\Booking\RescheduleAppointment;
use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\RescheduleAppointmentRequest;
use App\Models\Appointment;
use App\Models\ConsultingCredit;
use App\Models\User;
use App\Services\Booking\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class AppointmentController extends Controller
{
    public function index(Request $request, AvailabilityService $availability)
    {
        $user = $request->user();
        $credits = ConsultingCredit::with(['package', 'course.instructors'])->withCount(['appointments as scheduled_count' => fn ($q) => $q->where('status', 'scheduled')->where('ends_at', '>=', now())])
            ->where('user_id', $user->id)->orderBy('expires_at')->get();
        $usable = $credits->filter(fn ($c) => $c->isUsable());
        $allInstructors = User::role(['egitmen', 'yonetici'])->whereHas('availabilityRules', fn ($q) => $q->where('is_active', true))->orderBy('name')->get();

        // Erteleme kipi: ?ertele={randevu}
        $rescheduling = null;
        if ($request->integer('ertele')) {
            $rescheduling = Appointment::with(['instructor', 'credit.package'])->where('user_id', $user->id)->find($request->integer('ertele'));
            if ($rescheduling && ! $rescheduling->canBeRescheduledByStudent()) {
                return redirect('/panel/randevularim')->with('booking_error', __('Bu randevu artık ertelenemez.'));
            }
        }

        $credit = $rescheduling?->credit ?? $usable->firstWhere('id', (int) $request->query('kredi')) ?? $usable->first();
        // Eğitimle gelen hak yalnız o kursun eğitmenleriyle
        $instructors = $credit && ! $rescheduling ? $allInstructors->filter(fn ($i) => $credit->allowsInstructor($i))->values() : $allInstructors;
        $instructor = $rescheduling?->instructor ?? $instructors->firstWhere('id', (int) $request->query('egitmen')) ?? $instructors->first();
        $duration = $rescheduling ? $rescheduling->durationMinutes() : ($credit?->durationMinutes() ?? 60);

        $days = ($credit || $rescheduling) && $instructor
            ? $availability->bookableDays($instructor, $duration, null, $rescheduling?->id)
            : [];

        return view('panel.appointments', [
            'credits' => $credits, 'usable' => $usable, 'instructors' => $instructors, 'credit' => $credit, 'instructor' => $instructor,
            'days' => $days, 'rescheduling' => $rescheduling, 'requestedDate' => $request->query('tarih'),
            'upcoming' => Appointment::with('instructor')->where('user_id', $user->id)->where('ends_at', '>=', now())->where('status', 'scheduled')->orderBy('starts_at')->get(),
            'past' => Appointment::with('instructor')->where('user_id', $user->id)->where(fn ($q) => $q->where('ends_at', '<', now())->orWhere('status', '!=', 'scheduled'))->latest('starts_at')->limit(20)->get(),
        ]);
    }

    public function store(Request $request, BookAppointment $book)
    {
        $data = $request->validate([
            'credit' => ['required', 'integer'], 'instructor' => ['required', 'integer'], 'start' => ['required', 'date'],
            'mode' => ['nullable', 'in:online,in_person'], 'location' => ['nullable', 'string', 'max:60'],
        ]);
        $credit = ConsultingCredit::with(['package', 'course'])->where('user_id', $request->user()->id)->findOrFail($data['credit']);
        $instructor = User::findOrFail($data['instructor']);
        // Şekil seçilmediyse paketin izin verdiği tek şekil kullanılır
        $mode = $data['mode'] ?? ($credit->allowsOnline() ? 'online' : 'in_person');

        try {
            $book->handle($request->user(), $credit, $instructor, Carbon::parse($data['start']), $mode, $data['location'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('booking_error', $e->getMessage());
        }

        return redirect('/panel/randevularim')->with('status', __('Randevunuz oluşturuldu.'));
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment, RescheduleAppointment $reschedule)
    {
        try {
            $reschedule->handle($appointment, $request->start());
        } catch (InvalidArgumentException $e) {
            return back()->with('booking_error', $e->getMessage());
        }

        return redirect('/panel/randevularim')->with('status', __('Randevunuz yeni saate taşındı: :d.', ['d' => tr_date_long($appointment->starts_at).' '.$appointment->starts_at->format('H:i')]));
    }

    public function cancel(Request $request, Appointment $appointment, CancelAppointment $cancel)
    {
        abort_unless($appointment->user_id === $request->user()->id, 404);

        try {
            $result = $cancel->handle($appointment, by: $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('booking_error', $e->getMessage());
        }

        return back()->with('status', $result === 'refunded' ? __('Randevu iptal edildi, görüşme hakkınız iade edildi.') : __('Randevu iptal edildi. Süre geçtiği için görüşme hakkınız iade edilmedi.'));
    }

    /** Takvime ekle (.ics). */
    public function calendar(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->user_id === $request->user()->id && $appointment->status !== AppointmentStatus::Cancelled, 404);
        $appointment->loadMissing('instructor', 'credit.package', 'credit.course');
        $fmt = fn ($d) => $d->copy()->utc()->format('Ymd\THis\Z');
        $esc = fn ($t) => str_replace(["\r\n", "\n"], '\n', addcslashes((string) $t, ',;\\'));
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'morfikportal.com';
        $title = $appointment->credit?->title() ?? __('Danışmanlık görüşmesi');
        $location = $appointment->mode === 'in_person' ? __('Yüz yüze · :c', ['c' => $appointment->location]) : __('Online (bağlantı Panelim › Randevularım’da)');

        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Morfik Portal//Randevu//TR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'BEGIN:VEVENT', 'UID:appointment-'.$appointment->id.'@'.$host, 'DTSTAMP:'.$fmt(now()),
            'DTSTART:'.$fmt($appointment->starts_at), 'DTEND:'.$fmt($appointment->ends_at),
            'SUMMARY:'.$esc($title.' · '.$appointment->instructor?->name), 'LOCATION:'.$esc($location), 'URL:'.url('/panel/randevularim'),
            'BEGIN:VALARM', 'TRIGGER:-PT1H', 'ACTION:DISPLAY', 'DESCRIPTION:'.$esc($title), 'END:VALARM',
            'END:VEVENT', 'END:VCALENDAR'];

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="randevu-'.$appointment->starts_at->format('Y-m-d-Hi').'.ics"',
        ]);
    }
}

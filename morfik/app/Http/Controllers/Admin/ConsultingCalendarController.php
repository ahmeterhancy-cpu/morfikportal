<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Booking\CreateManualAppointment;
use App\Actions\Booking\RescheduleAppointment;
use App\Actions\Booking\UpdateMeetingLink;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Consulting\ManualAppointmentRequest;
use App\Http\Requests\Admin\Consulting\MeetingLinkRequest;
use App\Http\Requests\Admin\Consulting\RescheduleAppointmentRequest;
use App\Models\Appointment;
use App\Models\ConsultingCredit;
use App\Models\User;
use App\Services\Booking\AppointmentFilter;
use App\Services\Booking\ConsultingCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Yönetim › Danışmanlık: haftalık/günlük takvim, elle randevu, erteleme, görüşme bağlantısı, CSV. */
class ConsultingCalendarController extends Controller
{
    public function calendar(Request $request, ConsultingCalendar $calendar)
    {
        $this->authorize('viewAny', Appointment::class);
        $user = $request->user();
        $view = $request->query('gorunum') === 'gun' ? 'gun' : 'hafta';
        try {
            $date = $request->query('tarih') ? Carbon::createFromFormat('!Y-m-d', (string) $request->query('tarih')) : now()->startOfDay();
        } catch (\Throwable) {
            $date = now()->startOfDay();
        }
        $from = $view === 'gun' ? $date->copy()->startOfDay() : $date->copy()->startOfWeek(Carbon::MONDAY);

        $instructors = $this->instructors($user);
        $isInstructorOnly = ! $user->hasAnyRole(['yonetici', 'asistan']);
        $instructor = $isInstructorOnly ? $user : $instructors->firstWhere('id', $request->integer('egitmen'));
        $data = $calendar->build($from, $view === 'gun' ? 1 : 7, $instructor);

        $selected = $request->integer('randevu')
            ? Appointment::with(['user', 'instructor', 'credit.package', 'creator'])->find($request->integer('randevu'))
            : null;
        if ($selected && ! $user->can('view', $selected)) {
            $selected = null;
        }

        return view('admin.consulting.calendar', $data + [
            'view' => $view, 'from' => $from, 'date' => $date, 'instructors' => $instructors, 'instructor' => $instructor,
            'isInstructorOnly' => $isInstructorOnly, 'selected' => $selected,
            'step' => $view === 'gun' ? 1 : 7,
        ]);
    }

    public function store(ManualAppointmentRequest $request, CreateManualAppointment $create)
    {
        $v = $request->validated();
        try {
            $appointment = $create->handle(
                User::findOrFail($v['user_id']), User::findOrFail($v['instructor_id']), $request->start(), (int) $v['minutes'], $request->user(),
                isset($v['credit_id']) ? (int) $v['credit_id'] : null,
                ['mode' => $v['mode'], 'location' => $v['location'] ?? null, 'meeting_url' => $v['meeting_url'] ?? null, 'notes' => $v['notes'] ?? null],
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.consulting.calendar', ['tarih' => $appointment->starts_at->format('Y-m-d'), 'randevu' => $appointment->id, 'egitmen' => $request->query('egitmen')])
            ->with('status', __('Randevu oluşturuldu.'));
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment, RescheduleAppointment $reschedule)
    {
        try {
            $reschedule->handle($appointment, $request->start(), byStudent: false, minutes: $request->validated('minutes') ? (int) $request->validated('minutes') : null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.consulting.calendar', ['tarih' => $appointment->starts_at->format('Y-m-d'), 'randevu' => $appointment->id] + array_filter(['egitmen' => $request->query('egitmen'), 'gorunum' => $request->query('gorunum')]))
            ->with('status', __('Randevu yeni saate taşındı: :d.', ['d' => tr_date($appointment->starts_at).' '.$appointment->starts_at->format('H:i')]));
    }

    public function meetingLink(MeetingLinkRequest $request, Appointment $appointment, UpdateMeetingLink $link)
    {
        try {
            $link->handle($appointment, $request->validated('meeting_url'));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('Görüşme bağlantısı kaydedildi; öğrenci panelinde başlangıçtan :n dk önce görünür.', ['n' => setting('appointments.link_visible_minutes', 15)]));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Appointment::class);
        $rows = AppointmentFilter::query($request->user(), AppointmentFilter::filters($request))->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $writer = new CsvWriter;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(['Tarih', 'Başlangıç', 'Bitiş', 'Öğrenci', 'E-posta', 'Telefon', 'Eğitmen', 'Paket', 'Şekil', 'Şehir', 'Durum', 'Bağlantı', 'Not', 'Oluşturan']));
            foreach ($rows as $a) {
                $writer->addRow(Row::fromValues([
                    $a->starts_at->format('d.m.Y'), $a->starts_at->format('H:i'), $a->ends_at->format('H:i'),
                    $a->user?->name, $a->user?->email, $a->user?->phone, $a->instructor?->name, $a->credit?->package?->title ?? __('Haksız kayıt'),
                    $a->mode === 'in_person' ? 'Yüz yüze' : 'Online', $a->location, $a->status->label(), $a->meeting_url, $a->notes, $a->creator?->name ?? 'Öğrenci',
                ]));
            }
            $writer->close();
        }, 'randevular-'.now()->format('Ymd-Hi').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Elle randevu formu: öğrenci arama + kullanılabilir hakları. */
    public function students(Request $request): JsonResponse
    {
        $this->authorize('create', Appointment::class);
        $term = trim((string) $request->query('q'));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $users = User::where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
            ->orderBy('name')->limit(8)->get(['id', 'name', 'email', 'phone']);
        $credits = ConsultingCredit::with('package')->whereIn('user_id', $users->pluck('id'))->where('remaining', '>', 0)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->get()->groupBy('user_id');

        return response()->json($users->map(fn (User $u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone,
            'credits' => ($credits[$u->id] ?? collect())->map(fn ($c) => [
                'id' => $c->id, 'label' => $c->package->title.' ('.$c->remaining.'/'.$c->total.')', 'minutes' => (int) $c->package->duration_minutes,
                'cities' => $c->package->cities(), 'online' => (bool) ($c->package->delivery?->allowsOnline() ?? true),
            ])->values(),
        ])->values());
    }

    private function instructors(User $user)
    {
        return $user->hasAnyRole(['yonetici', 'asistan'])
            ? User::role(['egitmen', 'yonetici'])->orderBy('name')->get()
            : collect([$user]);
    }
}

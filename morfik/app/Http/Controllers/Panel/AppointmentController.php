<?php

namespace App\Http\Controllers\Panel;

use App\Actions\Booking\BookAppointment;
use App\Actions\Booking\CancelAppointment;
use App\Http\Controllers\Controller;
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
        $credits = ConsultingCredit::with('package')->where('user_id', $user->id)->orderBy('expires_at')->get();
        $usable = $credits->filter(fn ($c) => $c->remaining > 0 && (! $c->expires_at || $c->expires_at->isFuture()));
        $instructors = User::role(['egitmen', 'yonetici'])->whereHas('availabilityRules')->orderBy('name')->get();

        $credit = $usable->firstWhere('id', (int) $request->query('kredi')) ?? $usable->first();
        $instructor = $instructors->firstWhere('id', (int) $request->query('egitmen')) ?? $instructors->first();
        $date = $request->query('tarih') ? Carbon::parse($request->query('tarih'))->startOfDay() : null;

        $days = $slots = [];
        if ($credit && $instructor) {
            $days = $availability->openDays($instructor, (int) $credit->package->duration_minutes);
            $slots = $date ? $availability->slots($instructor, $date, (int) $credit->package->duration_minutes) : [];
        }

        return view('panel.appointments', [
            'credits' => $credits, 'usable' => $usable, 'instructors' => $instructors, 'credit' => $credit, 'instructor' => $instructor,
            'date' => $date, 'days' => $days, 'slots' => $slots,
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
        $credit = ConsultingCredit::with('package')->where('user_id', $request->user()->id)->findOrFail($data['credit']);
        $instructor = User::findOrFail($data['instructor']);
        // Şekil seçilmediyse paketin izin verdiği tek şekil kullanılır
        $mode = $data['mode'] ?? ($credit->package->delivery?->allowsOnline() === false ? 'in_person' : 'online');

        try {
            $book->handle($request->user(), $credit, $instructor, Carbon::parse($data['start']), $mode, $data['location'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('booking_error', $e->getMessage());
        }

        return redirect('/panel/randevularim')->with('status', __('Randevunuz oluşturuldu.'));
    }

    public function cancel(Request $request, Appointment $appointment, CancelAppointment $cancel)
    {
        abort_unless($appointment->user_id === $request->user()->id, 404);

        try {
            $result = $cancel->handle($appointment);
        } catch (InvalidArgumentException $e) {
            return back()->with('booking_error', $e->getMessage());
        }

        return back()->with('status', $result === 'refunded' ? __('Randevu iptal edildi, görüşme hakkınız iade edildi.') : __('Randevu iptal edildi. Süre geçtiği için görüşme hakkınız iade edilmedi.'));
    }
}

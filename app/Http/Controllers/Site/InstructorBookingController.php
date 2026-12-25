<?php

namespace App\Http\Controllers\Site;

use App\Actions\Booking\BookAppointment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\ProfileBookingRequest;
use App\Models\ConsultingCredit;
use App\Models\InstructorProfile;
use InvalidArgumentException;

/** Eğitmen profilinden randevu: hak öğrenciye ait ve bu eğitmenle kullanılabilir olmalı (BookAppointment denetler). */
class InstructorBookingController extends Controller
{
    public function store(ProfileBookingRequest $request, string $slug, BookAppointment $book)
    {
        $profile = InstructorProfile::public()->with('user')->where('slug', $slug)->firstOrFail();
        abort_unless($profile->accepts_bookings, 404);
        $credit = ConsultingCredit::with(['package', 'course'])->where('user_id', $request->user()->id)->findOrFail($request->validated('credit'));
        $mode = $request->validated('mode') ?? ($credit->allowsOnline() ? 'online' : 'in_person');

        try {
            $book->handle($request->user(), $credit, $profile->user, $request->start(), $mode, $request->validated('location'));
        } catch (InvalidArgumentException $e) {
            return redirect(url('/egitmenler/'.$profile->slug.'?hak='.$credit->id).'#randevu')->with('booking_error', $e->getMessage());
        }

        return redirect('/panel/randevularim')->with('status', __('Randevunuz oluşturuldu.'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Consulting\BookingProfileRequest;
use App\Models\InstructorProfile;

class BookingProfileController extends Controller
{
    public function update(BookingProfileRequest $request)
    {
        $profile = InstructorProfile::where('user_id', $request->instructorId())->firstOrFail();
        $profile->update(['accepts_bookings' => $request->boolean('accepts_bookings')]);

        return back()->with('status', $profile->accepts_bookings ? __('Profil sayfasında randevu bölümü açıldı.') : __('Profil sayfasında randevu bölümü kapatıldı.'));
    }
}

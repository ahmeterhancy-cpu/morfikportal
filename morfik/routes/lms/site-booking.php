<?php

use App\Http\Controllers\Site\InstructorBookingController;
use Illuminate\Support\Facades\Route;

// site-booking: eğitmen profilinden randevu (30.12.2026). web.php'de /egitmenler/{slug} rotasından önce yüklenir.
Route::post('/egitmenler/{slug}/randevu', [InstructorBookingController::class, 'store'])
    ->middleware(['auth', 'verified', 'feature:appointments', 'throttle:20,1'])->name('instructors.book');

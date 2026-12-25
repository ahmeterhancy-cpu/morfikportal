<?php

use App\Http\Controllers\Admin\BookingProfileController;
use Illuminate\Support\Facades\Route;

// admin-booking: eğitmenin profilinde randevu bölümü anahtarı (30.12.2026). /yonetim grubu içinde yüklenir.
// Müsaitlik ekranı (/yonetim/danismanlik/musaitlik) eğitmene yalnız kendi kurallarını gösterir; menüde "Müsaitliğim".
Route::middleware('feature:appointments')->prefix('danismanlik')->name('consulting.')->group(function () {
    Route::put('/profil-randevu', [BookingProfileController::class, 'update'])->name('booking-profile');
});

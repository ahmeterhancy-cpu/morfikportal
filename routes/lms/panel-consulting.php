<?php

use App\Http\Controllers\Panel\AppointmentController;
use Illuminate\Support\Facades\Route;

// panel-consulting: modül karşılaştırması (rsanal) ile eklenen rotalar (/panel, giriş + doğrulanmış e-posta)
Route::middleware('feature:appointments')->group(function () {
    Route::post('/randevularim/{appointment}/ertele', [AppointmentController::class, 'reschedule'])->middleware('throttle:20,1')->name('panel.appointments.reschedule');
    Route::get('/randevularim/{appointment}/takvim.ics', [AppointmentController::class, 'calendar'])->name('panel.appointments.ics');
});

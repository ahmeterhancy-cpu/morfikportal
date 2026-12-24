<?php

use App\Http\Controllers\Admin\ConsultingCalendarController;
use App\Http\Controllers\Admin\ConsultingController;
use Illuminate\Support\Facades\Route;

// admin-consulting: modül karşılaştırması (rsanal) ile eklenen rotalar (/yonetim, admin.)
Route::middleware('feature:appointments')->prefix('danismanlik')->name('consulting.')->group(function () {
    Route::get('/takvim', [ConsultingCalendarController::class, 'calendar'])->name('calendar');
    Route::get('/disa-aktar', [ConsultingCalendarController::class, 'export'])->name('export');
    Route::get('/ogrenci-ara', [ConsultingCalendarController::class, 'students'])->middleware('throttle:60,1')->name('students');
    Route::post('/randevular', [ConsultingCalendarController::class, 'store'])->name('appointments.store');
    Route::post('/randevular/{appointment}/ertele', [ConsultingCalendarController::class, 'reschedule'])->name('appointments.reschedule');
    Route::post('/randevular/{appointment}/baglanti', [ConsultingCalendarController::class, 'meetingLink'])->name('appointments.link');

    Route::put('/musaitlik/{rule}', [ConsultingController::class, 'updateRule'])->name('rules.update');
    Route::post('/musaitlik/kopyala', [ConsultingController::class, 'copyRules'])->name('rules.copy');
    Route::put('/randevu-kurallari', [ConsultingController::class, 'saveOptions'])->name('options');
});

<?php

// admin-sessions: çok günlü oturumlar, gün bazlı yoklama, tüm oturumlar ve yönetim takvimi (26.12.2026). Üst dosyanın grubu içinde yüklenir.

use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\SessionAttendanceController;
use App\Http\Controllers\Admin\SessionListController;
use Illuminate\Support\Facades\Route;

Route::get('oturumlar', [SessionListController::class, 'index'])->name('sessions.index');
Route::prefix('oturumlar/{session}')->whereNumber('session')->name('sessions.attendance')->group(function () {
    Route::get('/yoklama', [SessionAttendanceController::class, 'index']);
    Route::post('/yoklama', [SessionAttendanceController::class, 'toggle'])->name('.toggle');
    Route::get('/yoklama.csv', [SessionAttendanceController::class, 'export'])->name('.export');
});

Route::prefix('takvim')->name('calendar')->group(function () {
    Route::get('/', [CalendarController::class, 'index']);
    Route::post('/', [CalendarController::class, 'store'])->name('.store');
    Route::put('/{calendarEvent}', [CalendarController::class, 'update'])->whereNumber('calendarEvent')->name('.update');
    Route::delete('/{calendarEvent}', [CalendarController::class, 'destroy'])->whereNumber('calendarEvent')->name('.destroy');
});

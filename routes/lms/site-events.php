<?php

use App\Http\Controllers\Site\EventCalendarController;
use Illuminate\Support\Facades\Route;

// site-events: etkinlik takvimi (/etkinlikler/{slug} rotasından önce yüklenir)
Route::get('/etkinlikler/takvim', [EventCalendarController::class, 'index'])->name('events.calendar');

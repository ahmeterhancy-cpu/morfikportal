<?php

// admin-course-builder: Kurs Oluşturucu adım kayıtları (27.12.2026). Üst dosyanın /yonetim grubu içinde yüklenir.
// Ekranlar: GET /yonetim/kurslar/yeni, /yonetim/kurslar/{id}?adim=… (etkinlikler için /yonetim/etkinlikler/…).

use App\Http\Controllers\Admin\CourseBuilderController;
use App\Services\Courses\CourseSteps;
use Illuminate\Support\Facades\Route;

Route::prefix('kurs-olusturucu')->name('builder.')->controller(CourseBuilderController::class)->group(function () {
    Route::post('/', 'store')->name('store');
    Route::get('/adres', 'slug')->middleware('throttle:120,1')->name('slug');
    Route::put('/{course}/{step}', 'update')->whereNumber('course')->whereIn('step', CourseSteps::keys())->name('update');
});

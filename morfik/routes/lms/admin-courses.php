<?php

// admin-courses: LMS genişletmesi (24.12.2026). Üst dosyanın grubu içinde yüklenir.

use App\Http\Controllers\Admin\CourseController;
use Illuminate\Support\Facades\Route;

// Kurs/etkinlik listesi: toplu işlem, kopyalama, çöp (geri yükle / kalıcı sil). type rota varsayılanı ana gruptakiyle aynı.
foreach (['kurslar' => 'online', 'etkinlikler' => 'in_person'] as $lmsPrefix => $lmsType) {
    Route::prefix($lmsPrefix)->name($lmsType === 'online' ? 'courses.' : 'events.')->group(function () use ($lmsType) {
        Route::post('/toplu-islem', [CourseController::class, 'bulk'])->name('bulk')->defaults('type', $lmsType);
        Route::post('/{course}/kopyala', [CourseController::class, 'duplicate'])->name('duplicate')->defaults('type', $lmsType);
        Route::post('/cop/{id}/geri-yukle', [CourseController::class, 'restore'])->name('restore')->whereNumber('id')->defaults('type', $lmsType);
        Route::delete('/cop/{id}', [CourseController::class, 'forceDestroy'])->name('force-destroy')->whereNumber('id')->defaults('type', $lmsType);
    });
}

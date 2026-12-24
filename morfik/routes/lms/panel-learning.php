<?php

// panel-learning: LMS genişletmesi (24.12.2026). Üst dosyanın grubu içinde yüklenir.

use App\Http\Controllers\Panel\LearningController;
use App\Http\Controllers\Panel\LessonNoteController;
use Illuminate\Support\Facades\Route;

// Tamamlamayı geri al
Route::delete('/dersler/{lesson}/tamamla', [LearningController::class, 'uncomplete'])->name('panel.lesson.uncomplete');
// Ders eki indirme (erişim + kilit denetimli, private disk)
Route::get('/dersler/{lesson}/ekler/{attachment}', [LearningController::class, 'attachment'])->middleware('throttle:60,1')->name('panel.lesson.attachment');

// Ders notları
Route::post('/dersler/{lesson}/notlar', [LessonNoteController::class, 'store'])->middleware('throttle:60,1')->name('panel.notes.store');
Route::put('/notlar/{note}', [LessonNoteController::class, 'update'])->middleware('throttle:60,1')->name('panel.notes.update');
Route::delete('/notlar/{note}', [LessonNoteController::class, 'destroy'])->name('panel.notes.destroy');

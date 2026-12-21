<?php

use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QuizController;
use Illuminate\Support\Facades\Route;

/* Yönetim paneli: giriş + doğrulanmış e-posta + yönetim rolü. Ayrıntılı yetki Policy ile. */
Route::middleware(['web', 'auth', 'verified', 'role:yonetici|egitmen|asistan'])->prefix('yonetim')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Online kurslar ve yüz yüze etkinlikler aynı denetleyiciyi kullanır (type rota varsayılanı)
    foreach (['kurslar' => 'online', 'etkinlikler' => 'in_person'] as $prefix => $type) {
        Route::prefix($prefix)->name($type === 'online' ? 'courses.' : 'events.')->group(function () use ($type) {
            Route::get('/', [CourseController::class, 'index'])->name('index')->defaults('type', $type);
            Route::get('/yeni', [CourseController::class, 'create'])->name('create')->defaults('type', $type);
            Route::post('/', [CourseController::class, 'store'])->name('store')->defaults('type', $type);
            Route::get('/{course}', [CourseController::class, 'edit'])->name('edit')->defaults('type', $type);
            Route::put('/{course}', [CourseController::class, 'update'])->name('update')->defaults('type', $type);
            Route::delete('/{course}', [CourseController::class, 'destroy'])->name('destroy')->defaults('type', $type);
        });
    }

    Route::prefix('kurslar/{course}')->name('curriculum.')->group(function () {
        Route::get('/mufredat', [CurriculumController::class, 'show'])->name('show');
        Route::post('/bolumler', [CurriculumController::class, 'storeSection'])->name('section.store');
        Route::put('/bolumler/{section}', [CurriculumController::class, 'updateSection'])->name('section.update');
        Route::delete('/bolumler/{section}', [CurriculumController::class, 'destroySection'])->name('section.destroy');
        Route::post('/bolumler/{section}/dersler', [CurriculumController::class, 'storeLesson'])->name('lesson.store');
        Route::put('/dersler/{lesson}', [CurriculumController::class, 'updateLesson'])->name('lesson.update');
        Route::delete('/dersler/{lesson}', [CurriculumController::class, 'destroyLesson'])->name('lesson.destroy');
        Route::post('/dersler/{lesson}/tasi', [CurriculumController::class, 'moveLesson'])->name('lesson.move');
        Route::post('/bolumler/{section}/tasi', [CurriculumController::class, 'moveSection'])->name('section.move');
        Route::post('/dersler/{lesson}/ek', [CurriculumController::class, 'storeAttachment'])->name('attachment.store');
        Route::delete('/ekler/{attachment}', [CurriculumController::class, 'destroyAttachment'])->name('attachment.destroy');

        Route::get('/sinavlar', [QuizController::class, 'index'])->name('quiz.index');
        Route::post('/sinavlar', [QuizController::class, 'store'])->name('quiz.store');
        Route::put('/sinavlar/{quiz}', [QuizController::class, 'update'])->name('quiz.update');
        Route::delete('/sinavlar/{quiz}', [QuizController::class, 'destroy'])->name('quiz.destroy');
        Route::post('/sinavlar/{quiz}/sorular', [QuizController::class, 'storeQuestion'])->name('question.store');
        Route::delete('/sorular/{question}', [QuizController::class, 'destroyQuestion'])->name('question.destroy');
    });

    // Ders eki indirme: private disk, imzalı olmayan ama yetki denetimli
    Route::get('/ekler/{attachment}', [CurriculumController::class, 'download'])->name('attachment.download');
});

<?php

// admin-quizzes: LMS genişletmesi (24.12.2026). Üst dosyanın grubu içinde yüklenir.

use App\Http\Controllers\Admin\QuizAttemptController;
use App\Http\Controllers\Admin\QuizController;
use Illuminate\Support\Facades\Route;

Route::prefix('sinavlar')->name('quizzes.')->group(function () {
    Route::get('/', [QuizController::class, 'list'])->name('index');
    Route::post('/', [QuizController::class, 'storeGlobal'])->name('store');
    Route::get('/{quiz}', [QuizController::class, 'edit'])->whereNumber('quiz')->name('edit');
    Route::put('/{quiz}', [QuizController::class, 'save'])->whereNumber('quiz')->name('update');
    Route::delete('/{quiz}', [QuizController::class, 'remove'])->whereNumber('quiz')->name('destroy');

    Route::post('/{quiz}/sorular', [QuizController::class, 'addQuestion'])->whereNumber('quiz')->name('questions.store');
    Route::post('/{quiz}/sorular/sirala', [QuizController::class, 'reorder'])->whereNumber('quiz')->name('questions.reorder');
    Route::post('/{quiz}/sorular/kopyala', [QuizController::class, 'copyQuestions'])->whereNumber('quiz')->name('questions.copy');
    Route::put('/{quiz}/sorular/{question}', [QuizController::class, 'updateQuestion'])->whereNumber(['quiz', 'question'])->name('questions.update');
    Route::delete('/{quiz}/sorular/{question}', [QuizController::class, 'deleteQuestion'])->whereNumber(['quiz', 'question'])->name('questions.destroy');

    Route::get('/{quiz}/denemeler', [QuizAttemptController::class, 'index'])->whereNumber('quiz')->name('attempts');
    Route::post('/{quiz}/denemeler/yeniden-puanla', [QuizAttemptController::class, 'regradeAll'])->whereNumber('quiz')->name('attempts.regrade-all');
});

Route::prefix('sinav-denemeleri/{attempt}')->whereNumber('attempt')->name('quizzes.attempts.')->group(function () {
    Route::get('/', [QuizAttemptController::class, 'show'])->name('show');
    Route::put('/', [QuizAttemptController::class, 'grade'])->name('grade');
    Route::post('/yeniden-puanla', [QuizAttemptController::class, 'regrade'])->name('regrade');
});

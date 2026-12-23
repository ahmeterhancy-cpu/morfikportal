<?php

// panel-quizzes: öğrenci sınav oynatıcısı (24.12.2026). web.php'deki panel grubunun içinde yüklenir
// (prefix 'panel', auth + verified); rota adları bu yüzden 'panel.' ile başlar.

use App\Http\Controllers\Panel\QuizController;
use Illuminate\Support\Facades\Route;

Route::get('/sinavlar/{quiz}', [QuizController::class, 'show'])->whereNumber('quiz')->name('panel.quizzes.show');
Route::post('/sinavlar/{quiz}/basla', [QuizController::class, 'start'])->whereNumber('quiz')->middleware('throttle:20,1')->name('panel.quizzes.start');
Route::get('/sinav-denemeleri/{attempt}', [QuizController::class, 'take'])->whereNumber('attempt')->name('panel.quizzes.take');
Route::post('/sinav-denemeleri/{attempt}', [QuizController::class, 'submit'])->whereNumber('attempt')->middleware('throttle:30,1')->name('panel.quizzes.submit');
Route::get('/sinav-denemeleri/{attempt}/sonuc', [QuizController::class, 'result'])->whereNumber('attempt')->name('panel.quizzes.result');

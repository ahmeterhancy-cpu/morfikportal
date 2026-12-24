<?php

use App\Http\Controllers\Admin\AccountDeletionController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\StudentController;
use Illuminate\Support\Facades\Route;

// admin-community: modül karşılaştırması (rsanal) ile eklenen rotalar

// Öğrenci işlemleri (yalnız yönetici; denetleyicide denetlenir)
Route::post('ogrenciler/{student}/not', [StudentController::class, 'note'])->name('students.note');
Route::post('ogrenciler/{student}/dogrula', [StudentController::class, 'verify'])->name('students.verify');
Route::post('ogrenciler/{student}/parola-baglantisi', [StudentController::class, 'resetLink'])->middleware('throttle:6,1')->name('students.reset-link');

// Yorumlar & Soru-Cevap: toplu işlem ve silme
Route::post('yorumlar/toplu', [ModerationController::class, 'bulkReviews'])->name('reviews.bulk');
Route::delete('yorumlar/{review}', [ModerationController::class, 'destroyReview'])->name('reviews.destroy');
Route::post('sorular/toplu', [ModerationController::class, 'bulkQuestions'])->name('questions.bulk');
Route::delete('sorular/{question}', [ModerationController::class, 'destroyQuestion'])->name('questions.destroy');
Route::delete('yanitlar/{answer}', [ModerationController::class, 'destroyAnswer'])->name('answers.destroy');

// İletişim mesajları: detay, yanıt, toplu işlem, silme
Route::post('mesajlar/toplu', [MessageController::class, 'bulk'])->name('messages.bulk');
Route::get('mesajlar/{message}', [MessageController::class, 'show'])->whereNumber('message')->name('messages.show');
Route::post('mesajlar/{message}/yanit', [MessageController::class, 'reply'])->middleware('throttle:20,1')->name('messages.reply');
Route::delete('mesajlar/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

// Bülten aboneleri (yalnız yönetici)
Route::prefix('bulten')->name('newsletter.')->controller(NewsletterController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/disa-aktar', 'export')->name('export');
    Route::put('/{subscriber}', 'update')->name('update');
    Route::delete('/{subscriber}', 'destroy')->name('destroy');
});

// KVKK hesap kapatma talepleri (yalnız yönetici)
Route::prefix('hesap-kapatma')->name('deletions.')->controller(AccountDeletionController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/{user}/onayla', 'approve')->whereNumber('user')->name('approve');
    Route::post('/{user}/reddet', 'reject')->whereNumber('user')->name('reject');
});

<?php

use App\Http\Controllers\Panel\AccountDeletionController;
use App\Http\Controllers\Panel\FavoriteController;
use App\Http\Controllers\Panel\QuestionController;
use Illuminate\Support\Facades\Route;

// panel-community: modül karşılaştırması (rsanal) ile eklenen rotalar

Route::get('/sorularim', [QuestionController::class, 'index'])->name('panel.questions');
Route::post('/sorularim', [QuestionController::class, 'store'])->middleware('throttle:10,1')->name('panel.questions.store');

Route::get('/favorilerim', [FavoriteController::class, 'index'])->name('panel.favorites');
Route::post('/favorilerim/{course}', [FavoriteController::class, 'toggle'])->middleware('throttle:60,1')->name('panel.favorites.toggle');

Route::post('/hesabim/kapatma-talebi', [AccountDeletionController::class, 'store'])->middleware('throttle:5,1')->name('panel.account.deletion');
Route::delete('/hesabim/kapatma-talebi', [AccountDeletionController::class, 'destroy'])->name('panel.account.deletion.cancel');

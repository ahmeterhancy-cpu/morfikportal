<?php

// admin-imports: CSV/XLSX içe aktarma (kurs+müfredat, sınav soruları, kullanıcılar). Üst dosyanın grubu içinde yüklenir.

use App\Enums\ImportType;
use App\Http\Controllers\Admin\ImportController;
use Illuminate\Support\Facades\Route;

Route::prefix('ice-aktar')->name('imports.')->controller(ImportController::class)->group(function () {
    $types = array_map(fn (ImportType $t) => $t->value, ImportType::cases());

    Route::get('/', 'index')->name('index');
    Route::get('/onizleme/{token}', 'preview')->where('token', '[A-Za-z0-9]{40}')->name('preview');
    Route::post('/onizleme/{token}', 'commit')->where('token', '[A-Za-z0-9]{40}')->name('commit');
    Route::delete('/onizleme/{token}', 'discard')->where('token', '[A-Za-z0-9]{40}')->name('discard');
    Route::get('/onizleme/{token}/hatalar.csv', 'errors')->where('token', '[A-Za-z0-9]{40}')->name('errors');
    Route::get('/{type}', 'create')->whereIn('type', $types)->name('create');
    Route::post('/{type}', 'upload')->whereIn('type', $types)->name('upload');
    Route::get('/{type}/ornek.csv', 'template')->whereIn('type', $types)->name('template');
});

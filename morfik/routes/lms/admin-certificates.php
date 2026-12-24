<?php

// admin-certificates: sertifika şablonları + sertifika PDF'ini yeniden oluşturma (26.12.2026).
// Üst dosyanın (routes/admin.php) /yonetim grubu içinde yüklenir. Modül kapalıysa 404.

use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\CertificateTemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware('feature:certificates')->group(function () {
    Route::prefix('sertifika-sablonlari')->name('certificate-templates.')->controller(CertificateTemplateController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/yeni', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::match(['post', 'put'], '/onizle', 'previewDraft')->name('preview-draft');
        Route::get('/{template}', 'edit')->whereNumber('template')->name('edit');
        Route::put('/{template}', 'update')->whereNumber('template')->name('update');
        Route::delete('/{template}', 'destroy')->whereNumber('template')->name('destroy');
        Route::get('/{template}/onizle', 'preview')->whereNumber('template')->name('preview');
        Route::post('/{template}/kopyala', 'duplicate')->whereNumber('template')->name('duplicate');
        Route::post('/{template}/varsayilan', 'makeDefault')->whereNumber('template')->name('default');
    });

    Route::post('sertifikalar/{certificate}/yeniden-olustur', [CertificateController::class, 'regenerate'])->whereNumber('certificate')->name('certificates.regenerate');
});

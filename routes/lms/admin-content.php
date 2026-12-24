<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\HomeReviewController;
use App\Http\Controllers\Admin\HomeSlideController;
use App\Http\Controllers\Admin\NotificationTemplateController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use Illuminate\Support\Facades\Route;

// admin-content: modül karşılaştırması (rsanal) ile eklenen rotalar — site ve içerik (yalnız yönetici; denetim controller/FormRequest'te)

// Ana sayfa › hero slaytları (home_blocks hero.settings.slides)
Route::prefix('ana-sayfa-slaytlar')->name('home-slides.')->controller(HomeSlideController::class)->group(function () {
    Route::post('/', 'store')->name('store');
    Route::put('/ayarlar', 'settings')->name('settings');
    Route::put('/{slide}', 'update')->name('update');
    Route::post('/{slide}/tasi', 'move')->name('move');
    Route::delete('/{slide}', 'destroy')->name('destroy');
});

// Duyurular (üst şerit + ana sayfa penceresi)
Route::prefix('duyurular')->name('announcements.')->controller(AnnouncementController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::put('/{announcement}', 'update')->name('update');
    Route::delete('/{announcement}', 'destroy')->name('destroy');
});

// SSS
Route::prefix('sss')->name('faqs.')->controller(FaqController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::put('/{faq}', 'update')->name('update');
    Route::post('/{faq}/tasi', 'move')->name('move');
    Route::delete('/{faq}', 'destroy')->name('destroy');
});

// Blog (modül anahtarı: blog)
Route::middleware('feature:blog')->group(function () {
    Route::prefix('blog')->name('posts.')->controller(PostController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/yeni', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{post}/duzenle', 'edit')->name('edit');
        Route::put('/{post}', 'update')->name('update');
        Route::post('/{post}/simdi-yayinla', 'publishNow')->name('publish-now');
        Route::delete('/{post}', 'destroy')->name('destroy');
    });
    Route::prefix('blog-kategorileri')->name('post-categories.')->controller(PostCategoryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{category}', 'update')->name('update');
        Route::delete('/{category}', 'destroy')->name('destroy');
    });
});

// Sayfalar: yeni sayfa, silme, yasal metin sürüm arşivi (düzenleme rotaları routes/admin.php)
Route::get('sayfalar/yeni', [PageController::class, 'create'])->name('pages.create');
Route::post('sayfalar', [PageController::class, 'store'])->name('pages.store');
Route::delete('sayfalar/{page}', [PageController::class, 'destroy'])->whereNumber('page')->name('pages.destroy');
Route::get('sayfalar/{page}/surum/{version}', [PageController::class, 'version'])->whereNumber(['page', 'version'])->name('pages.version');

// Bildirim (e-posta) şablonları
Route::prefix('bildirim-sablonlari')->name('notification-templates.')->controller(NotificationTemplateController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{key}', 'edit')->where('key', '[a-z_]+')->name('edit');
    Route::put('/{key}', 'update')->where('key', '[a-z_]+')->name('update');
    Route::delete('/{key}', 'destroy')->where('key', '[a-z_]+')->name('destroy');
});

// Onaylı yorumu ana sayfa "Öğrenci yorumları" bloğuna ekle/çıkar (Yorumlar ekranındaki düğme)
Route::put('yorumlar/{review}/ana-sayfa', HomeReviewController::class)->name('reviews.home');

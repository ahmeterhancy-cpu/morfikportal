<?php

use App\Http\Controllers\Site\CatalogController;
use App\Http\Controllers\Site\ConsentController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

Route::get('/egitimler', [CatalogController::class, 'courses'])->name('courses.index');
Route::get('/egitimler/{slug}', [CatalogController::class, 'course'])->name('courses.show');

Route::get('/etkinlikler', [CatalogController::class, 'events'])->name('events.index');
Route::get('/etkinlikler/{slug}', [CatalogController::class, 'event'])->name('events.show');

Route::get('/danismanlik', [CatalogController::class, 'consulting'])->middleware('feature:appointments')->name('consulting');
Route::get('/uyelik', [CatalogController::class, 'membership'])->middleware('feature:membership_page')->name('membership');
Route::get('/kitaplar', [CatalogController::class, 'books'])->name('books');

Route::get('/hakkimizda', [PageController::class, 'about'])->name('about');
Route::get('/sss', [PageController::class, 'faq'])->name('faq');
Route::get('/yasal/{slug}', [PageController::class, 'legal'])->name('legal');
Route::get('/sertifika-dogrula', [PageController::class, 'verifyCertificate'])->middleware('feature:certificates')->name('certificate.verify');

Route::get('/iletisim', [ContactController::class, 'show'])->name('contact');
Route::post('/iletisim', [ContactController::class, 'send'])->middleware('throttle:5,1')->name('contact.send');
Route::post('/bulten', [ContactController::class, 'subscribe'])->middleware('throttle:5,1')->name('newsletter');
Route::post('/cerez-tercihi', [ConsentController::class, 'store'])->middleware('throttle:20,1')->name('consent');

Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);

if (app()->environment(['local', 'testing'])) {
    Route::view('/_tasarim', 'dev.tasarim');
}

// E-posta doğrulama (6 haneli kod). Rota adı 'verification.notice': 'verified' ara katmanı buraya yönlendirir.
Route::middleware('auth')->group(function () {
    Route::get('/eposta-dogrula', [\App\Http\Controllers\Auth\EmailCodeController::class, 'show'])->name('verification.notice');
    Route::post('/eposta-dogrula', [\App\Http\Controllers\Auth\EmailCodeController::class, 'verify'])->middleware('throttle:10,1')->name('verification.verify');
    Route::post('/eposta-dogrula/yeniden', [\App\Http\Controllers\Auth\EmailCodeController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
});

// Öğrenci paneli (Faz 6'da genişler)
Route::middleware(['auth', 'verified'])->prefix('panel')->group(function () {
    Route::get('/', [\App\Http\Controllers\Panel\AccountController::class, 'dashboard'])->name('panel');
    Route::get('/hesabim', [\App\Http\Controllers\Panel\AccountController::class, 'account'])->name('panel.account');
    Route::post('/hesabim/izinler', [\App\Http\Controllers\Panel\AccountController::class, 'consents'])->name('panel.consents');
});

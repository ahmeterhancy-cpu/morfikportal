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
// Ücretsiz online kursa sepetsiz kayıt (girişten dönen GET kurs sayfasına yönlenir)
Route::post('/egitimler/{slug}/kaydol', [\App\Http\Controllers\Site\FreeEnrollmentController::class, 'store'])->middleware(['auth', 'verified', 'throttle:20,1'])->name('courses.enroll');
Route::get('/egitimler/{slug}/kaydol', fn (string $slug) => redirect('/egitimler/'.$slug));

require __DIR__.'/lms/site-events.php';
require __DIR__.'/lms/site-community.php';
require __DIR__.'/lms/site-consulting.php';
require __DIR__.'/lms/site-content.php'; // takvim vb. ({slug} rotasından önce)
require __DIR__.'/lms/site-booking.php'; // eğitmen profilinden randevu
Route::get('/etkinlikler', [CatalogController::class, 'events'])->name('events.index');
Route::get('/etkinlikler/{slug}', [CatalogController::class, 'event'])->name('events.show');

Route::get('/danismanlik', [CatalogController::class, 'consulting'])->middleware('feature:appointments')->name('consulting');
Route::get('/sifa-ve-enerji', [CatalogController::class, 'healing'])->middleware('feature:appointments')->name('healing');
Route::get('/uyelik', [CatalogController::class, 'membership'])->middleware('feature:membership_page')->name('membership');
Route::get('/egitmenler', [\App\Http\Controllers\Site\InstructorController::class, 'index'])->name('instructors');
Route::get('/egitmenler/{slug}', [\App\Http\Controllers\Site\InstructorController::class, 'show'])->name('instructors.show');
// Mağaza (dijital + fiziksel ürünler; kitaplar e-kitap olarak burada)
Route::middleware('feature:shop')->group(function () {
    Route::get('/magaza', [\App\Http\Controllers\Site\ShopController::class, 'index'])->name('shop');
    Route::get('/magaza/{slug}', [\App\Http\Controllers\Site\ShopController::class, 'show'])->name('shop.show');
});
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
    require __DIR__.'/lms/panel-learning.php'; // LMS öğrenci tarafı genişletmesi
    require __DIR__.'/lms/panel-quizzes.php'; // LMS sınav oynatıcı
    require __DIR__.'/lms/panel-sales.php';
    require __DIR__.'/lms/panel-community.php';
    require __DIR__.'/lms/panel-consulting.php';
    Route::get('/', [\App\Http\Controllers\Panel\AccountController::class, 'dashboard'])->name('panel');
    Route::get('/hesabim', [\App\Http\Controllers\Panel\AccountController::class, 'account'])->name('panel.account');
    Route::get('/egitimlerim', [\App\Http\Controllers\Panel\LearningController::class, 'index'])->name('panel.courses');
    Route::get('/egitimlerim/{slug}/izle', [\App\Http\Controllers\Panel\LearningController::class, 'watch'])->name('panel.watch');
    Route::post('/dersler/{lesson}/tamamla', [\App\Http\Controllers\Panel\LearningController::class, 'complete'])->name('panel.lesson.complete');
    Route::post('/dersler/{lesson}/konum', [\App\Http\Controllers\Panel\LearningController::class, 'position'])->middleware('throttle:120,1')->name('panel.lesson.position');
    Route::get('/biletlerim', [\App\Http\Controllers\Panel\TicketController::class, 'index'])->middleware('feature:event_capacity')->name('panel.tickets');
    Route::get('/biletlerim/{ticket}/qr.svg', [\App\Http\Controllers\Panel\TicketController::class, 'qr'])->name('panel.tickets.qr');
    Route::get('/biletlerim/{ticket}/takvim.ics', [\App\Http\Controllers\Panel\TicketController::class, 'calendar'])->name('panel.tickets.ics');
    Route::middleware('feature:appointments')->group(function () {
        Route::get('/randevularim', [\App\Http\Controllers\Panel\AppointmentController::class, 'index'])->name('panel.appointments');
        Route::post('/randevularim', [\App\Http\Controllers\Panel\AppointmentController::class, 'store'])->middleware('throttle:20,1')->name('panel.appointments.store');
        Route::post('/randevularim/{appointment}/iptal', [\App\Http\Controllers\Panel\AppointmentController::class, 'cancel'])->name('panel.appointments.cancel');
    });
    Route::middleware('feature:certificates')->group(function () {
        Route::get('/sertifikalarim', [\App\Http\Controllers\Panel\CertificateController::class, 'index'])->name('panel.certificates');
        Route::get('/sertifikalarim/{certificate}/indir', [\App\Http\Controllers\Panel\CertificateController::class, 'download'])->name('panel.certificates.download');
    });
    Route::middleware('feature:membership_page')->group(function () {
        Route::get('/abonelik', [\App\Http\Controllers\Panel\SubscriptionController::class, 'index'])->name('panel.subscription');
        Route::post('/abonelik/{subscription}/iptal', [\App\Http\Controllers\Panel\SubscriptionController::class, 'cancel'])->name('panel.subscription.cancel');
    });
    Route::post('/egitimlerim/{course}/yorum', [\App\Http\Controllers\Panel\FeedbackController::class, 'review'])->middleware('throttle:10,1')->name('panel.review');
    Route::post('/egitimlerim/{course}/soru', [\App\Http\Controllers\Panel\FeedbackController::class, 'question'])->middleware('throttle:10,1')->name('panel.question');
    Route::get('/siparislerim', [\App\Http\Controllers\Panel\OrderController::class, 'index'])->name('panel.orders');
    Route::middleware('feature:shop')->group(function () {
        Route::get('/dosyalarim', [\App\Http\Controllers\Panel\DownloadController::class, 'index'])->name('panel.downloads');
        // Kişiye özel ve kısa süreli imzalı bağlantı; başkası açarsa (oturum/sahiplik yok) 404
        Route::get('/dosyalarim/{product}/indir', [\App\Http\Controllers\Panel\DownloadController::class, 'download'])->middleware(['signed', 'throttle:30,1'])->name('panel.downloads.file');
    });
    Route::post('/hesabim/izinler', [\App\Http\Controllers\Panel\AccountController::class, 'consents'])->name('panel.consents');
});

// Bekleme listesi (giriş + doğrulanmış e-posta)
Route::middleware(['auth', 'verified', 'feature:event_capacity'])->group(function () {
    Route::post('/etkinlikler/oturum/{session}/bekleme-listesi', [\App\Http\Controllers\Site\WaitlistController::class, 'join'])->middleware('throttle:10,1')->name('waitlist.join');
    Route::delete('/etkinlikler/oturum/{session}/bekleme-listesi', [\App\Http\Controllers\Site\WaitlistController::class, 'leave'])->name('waitlist.leave');
});

// Sepet (misafir de kullanabilir)
Route::get('/sepet', [\App\Http\Controllers\Checkout\CartController::class, 'show'])->name('cart');
Route::post('/sepet/ekle', [\App\Http\Controllers\Checkout\CartController::class, 'add'])->middleware('throttle:60,1')->name('cart.add');
Route::delete('/sepet/{item}', [\App\Http\Controllers\Checkout\CartController::class, 'remove'])->name('cart.remove');
Route::patch('/sepet/{item}', [\App\Http\Controllers\Checkout\CartController::class, 'quantity'])->middleware('throttle:60,1')->name('cart.quantity');
Route::post('/sepet/kupon', [\App\Http\Controllers\Checkout\CartController::class, 'coupon'])->middleware('throttle:20,1')->name('cart.coupon');

// Ödeme (giriş + doğrulanmış e-posta)
Route::middleware(['auth', 'verified'])->prefix('odeme')->group(function () {
    Route::get('/', [\App\Http\Controllers\Checkout\CheckoutController::class, 'show'])->name('checkout');
    Route::post('/', [\App\Http\Controllers\Checkout\CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/sonuc/{number}', [\App\Http\Controllers\Checkout\CheckoutController::class, 'result'])->name('checkout.result');
    Route::get('/havale/{number}', [\App\Http\Controllers\Checkout\CheckoutController::class, 'bank'])->name('checkout.bank');
    Route::post('/havale/{number}/dekont', [\App\Http\Controllers\Checkout\CheckoutController::class, 'receipt'])->middleware('throttle:10,1')->name('checkout.receipt');
    Route::get('/sahte/{number}', [\App\Http\Controllers\Checkout\CheckoutController::class, 'fake'])->name('checkout.fake');
});

// Ödeme sağlayıcısı bildirimi: CSRF ve oturum yok, imza doğrulamalı (bootstrap/app.php'de CSRF muafiyeti)
Route::post('/odeme/bildirim', \App\Http\Controllers\Checkout\PaymentCallbackController::class)->name('payment.callback');

// Önizleme dersi (herkese açık)
Route::get('/egitimler/{slug}/onizleme/{lesson}', [\App\Http\Controllers\Panel\LearningController::class, 'preview'])->name('courses.preview');

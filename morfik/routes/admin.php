<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\ConsultingController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\HomeBlockController;
use App\Http\Controllers\Admin\InstructorController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TextController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EarningController;
use App\Http\Controllers\Admin\EventSessionController;
use App\Http\Controllers\Admin\QuizController;
use Illuminate\Support\Facades\Route;

/* Yönetim paneli: giriş + doğrulanmış e-posta + yönetim rolü. Ayrıntılı yetki Policy ile. */
Route::middleware(['web', 'auth', 'verified', 'role:yonetici|egitmen|asistan', \App\Http\Middleware\GrantMaintenanceBypass::class])->prefix('yonetim')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Online kurslar ve yüz yüze etkinlikler aynı denetleyiciyi kullanır (type rota varsayılanı)
    foreach (['kurslar' => 'online', 'etkinlikler' => 'in_person'] as $prefix => $type) {
        Route::prefix($prefix)->name($type === 'online' ? 'courses.' : 'events.')->group(function () use ($type) {
            Route::get('/', [CourseController::class, 'index'])->name('index')->defaults('type', $type);
            // Oluştur/düzenle ekranı Kurs Oluşturucu (adım adım). POST/PUT tek form uyumluluğu için duruyor.
            Route::get('/yeni', [\App\Http\Controllers\Admin\CourseBuilderController::class, 'create'])->name('create')->defaults('type', $type);
            Route::post('/', [CourseController::class, 'store'])->name('store')->defaults('type', $type);
            Route::get('/{course}', [\App\Http\Controllers\Admin\CourseBuilderController::class, 'edit'])->name('edit')->defaults('type', $type);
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

    // Etkinlik oturumları, katılımcılar, yoklama
    Route::get('etkinlikler/{course}/oturumlar', [EventSessionController::class, 'index'])->name('events.sessions');
    Route::post('etkinlikler/{course}/oturumlar', [EventSessionController::class, 'store'])->name('events.sessions.store');
    Route::prefix('oturumlar/{session}')->name('sessions.')->group(function () {
        Route::get('/', [EventSessionController::class, 'show'])->name('show');
        Route::put('/', [EventSessionController::class, 'update'])->name('update');
        Route::delete('/', [EventSessionController::class, 'destroy'])->name('destroy');
        Route::get('/katilimcilar.csv', [EventSessionController::class, 'export'])->name('export');
    });
    Route::post('biletler/{ticket}/giris', [EventSessionController::class, 'checkIn'])->name('tickets.checkin');
    Route::delete('biletler/{ticket}/giris', [EventSessionController::class, 'undoCheckIn'])->name('tickets.undo');
    Route::post('biletler/{ticket}/iptal', [EventSessionController::class, 'cancelTicket'])->name('tickets.cancel');
    Route::get('bilet/{code}', [EventSessionController::class, 'lookup'])->name('tickets.lookup');
    Route::post('bilet/{code}/giris', [EventSessionController::class, 'lookupCheckIn'])->name('tickets.lookup.checkin');

    // Danışmanlık (özellik anahtarı: appointments)
    Route::middleware('feature:appointments')->prefix('danismanlik')->name('consulting.')->group(function () {
        Route::get('/', [ConsultingController::class, 'appointments'])->name('appointments');
        Route::put('/randevular/{appointment}', [ConsultingController::class, 'updateAppointment'])->name('appointments.update');
        Route::post('/randevular/{appointment}/iptal', [ConsultingController::class, 'cancelAppointment'])->name('appointments.cancel');
        Route::get('/paketler', [ConsultingController::class, 'packages'])->name('packages');
        Route::post('/paketler', [ConsultingController::class, 'storePackage'])->name('packages.store');
        Route::put('/paketler/{package}', [ConsultingController::class, 'updatePackage'])->name('packages.update');
        Route::delete('/paketler/{package}', [ConsultingController::class, 'destroyPackage'])->name('packages.destroy');
        Route::get('/musaitlik', [ConsultingController::class, 'availability'])->name('availability');
        Route::post('/musaitlik', [ConsultingController::class, 'storeRule'])->name('rules.store');
        Route::delete('/musaitlik/{rule}', [ConsultingController::class, 'destroyRule'])->name('rules.destroy');
        Route::post('/istisnalar', [ConsultingController::class, 'storeException'])->name('exceptions.store');
        Route::delete('/istisnalar/{exception}', [ConsultingController::class, 'destroyException'])->name('exceptions.destroy');
    });

    // Abonelik planları (özellik: membership_page), kuponlar, sertifikalar (özellik: certificates), moderasyon
    Route::middleware('feature:membership_page')->prefix('abonelikler')->name('plans.')->group(function () {
        Route::get('/', [PlanController::class, 'index'])->name('index');
        Route::post('/', [PlanController::class, 'store'])->name('store');
        Route::put('/{plan}', [PlanController::class, 'update'])->name('update');
        Route::delete('/{plan}', [PlanController::class, 'destroy'])->name('destroy');
        Route::post('/aboneler/{subscription}', [PlanController::class, 'adjust'])->name('adjust');
    });
    Route::middleware('feature:shop')->prefix('urunler')->name('products.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ProductController::class, 'index'])->name('index');
        Route::get('/yeni', [\App\Http\Controllers\Admin\ProductController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\ProductController::class, 'store'])->name('store');
        Route::get('/{product}/duzenle', [\App\Http\Controllers\Admin\ProductController::class, 'edit'])->name('edit');
        Route::put('/{product}', [\App\Http\Controllers\Admin\ProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [\App\Http\Controllers\Admin\ProductController::class, 'destroy'])->name('destroy');
    });
    Route::prefix('kuponlar')->name('coupons.')->group(function () {
        Route::get('/', [CouponController::class, 'index'])->name('index');
        Route::post('/', [CouponController::class, 'store'])->name('store');
        Route::put('/{coupon}', [CouponController::class, 'update'])->name('update');
        Route::delete('/{coupon}', [CouponController::class, 'destroy'])->name('destroy');
    });
    Route::middleware('feature:certificates')->prefix('sertifikalar')->name('certificates.')->group(function () {
        Route::get('/', [CertificateController::class, 'index'])->name('index');
        Route::post('/', [CertificateController::class, 'store'])->name('store');
        Route::get('/{certificate}/indir', [CertificateController::class, 'download'])->name('download');
        Route::delete('/{certificate}', [CertificateController::class, 'destroy'])->name('destroy');
    });
    Route::get('yorumlar', [ModerationController::class, 'reviews'])->name('reviews');
    Route::put('yorumlar/{review}', [ModerationController::class, 'updateReview'])->name('reviews.update');
    Route::get('sorular', [ModerationController::class, 'questions'])->name('questions');
    Route::put('sorular/{question}', [ModerationController::class, 'updateQuestion'])->name('questions.update');
    Route::post('sorular/{question}/yanit', [ModerationController::class, 'answer'])->name('questions.answer');

    // Kategoriler (yönetici)
    Route::get('/profilim', [InstructorController::class, 'mine'])->name('instructors.mine');
    Route::put('/profilim', [InstructorController::class, 'updateMine'])->name('instructors.mine.update');
    Route::prefix('egitmenler')->name('instructors.')->group(function () {
        Route::get('/', [InstructorController::class, 'index'])->name('index');
        Route::get('/yeni', [InstructorController::class, 'create'])->name('create');
        Route::post('/', [InstructorController::class, 'store'])->name('store');
        Route::get('/{profile}', [InstructorController::class, 'edit'])->name('edit');
        Route::put('/{profile}', [InstructorController::class, 'update'])->name('update');
        Route::delete('/{profile}', [InstructorController::class, 'destroy'])->name('destroy');
    });

    // Satış payları: yönetici hakedişleri öder, eğitmen kendi kazancını görür
    Route::get('hakedisler', [EarningController::class, 'index'])->name('earnings.index');
    Route::post('hakedisler/{user}/ode', [EarningController::class, 'pay'])->name('earnings.pay');
    Route::put('hakedisler/iban', [EarningController::class, 'updateAdminIban'])->name('earnings.iban');
    Route::get('kazanclarim', [EarningController::class, 'mine'])->name('earnings.mine');
    Route::put('kazanclarim', [EarningController::class, 'updateMine'])->name('earnings.mine.update');

    Route::prefix('kategoriler')->name('categories.')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
    });

    // Siparişler, öğrenciler, site yönetimi (yalnız yönetici; denetleyicilerde de kontrol edilir)
    Route::prefix('siparisler')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/disa-aktar', [OrderController::class, 'export'])->name('export');
        Route::get('/dekont/{transfer}', [OrderController::class, 'receipt'])->name('receipt');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::post('/{order}/onayla', [OrderController::class, 'approve'])->name('approve');
        Route::post('/{order}/reddet', [OrderController::class, 'reject'])->name('reject');
        Route::post('/{order}/iptal', [OrderController::class, 'cancel'])->name('cancel');
        Route::post('/{order}/iade', [OrderController::class, 'refund'])->name('refund');
        Route::post('/{order}/kargo', [OrderController::class, 'ship'])->name('ship');
    });
    Route::prefix('ogrenciler')->name('students.')->group(function () {
        Route::get('/', [StudentController::class, 'index'])->name('index');
        Route::get('/disa-aktar', [StudentController::class, 'export'])->name('export');
        Route::get('/{student}', [StudentController::class, 'show'])->name('show');
        Route::post('/{student}/erisim', [StudentController::class, 'grant'])->name('grant');
        Route::delete('/{student}/erisim/{enrollment}', [StudentController::class, 'revoke'])->name('revoke');
    });
    Route::prefix('kullanicilar')->name('users.')->controller(\App\Http\Controllers\Admin\UserController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/yeni', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{user}', 'edit')->name('edit');
        Route::put('/{user}', 'update')->name('update');
        Route::put('/{user}/rol', 'updateRole')->name('role');
        Route::post('/{user}/parola-baglantisi', 'sendReset')->name('reset-link');
        Route::put('/{user}/parola', 'setPassword')->name('password');
        Route::delete('/{user}', 'destroy')->name('destroy');
    });
    Route::get('ana-sayfa', [HomeBlockController::class, 'index'])->name('home-blocks');
    Route::put('ana-sayfa/{block}', [HomeBlockController::class, 'update'])->name('home-blocks.update');
    Route::post('ana-sayfa/{block}/tasi', [HomeBlockController::class, 'move'])->name('home-blocks.move');
    Route::get('sayfalar', [PageController::class, 'index'])->name('pages');
    Route::get('sayfalar/{page}', [PageController::class, 'edit'])->whereNumber('page')->name('pages.edit');
    Route::put('sayfalar/{page}', [PageController::class, 'update'])->whereNumber('page')->name('pages.update');
    Route::get('site-metinleri', [TextController::class, 'index'])->name('texts');
    Route::post('site-metinleri', [TextController::class, 'update'])->name('texts.update');
    Route::get('raporlar', [ReportController::class, 'index'])->name('reports');
    Route::get('ayarlar', [SettingsController::class, 'edit'])->name('settings');
    Route::put('ayarlar', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('bakim-modu', [\App\Http\Controllers\Admin\MaintenanceController::class, 'update'])->name('maintenance.update');
    Route::get('mesajlar', [MessageController::class, 'index'])->name('messages');
    Route::put('mesajlar/{message}', [MessageController::class, 'update'])->name('messages.update');
    Route::get('mesajlar/aboneler.csv', [MessageController::class, 'exportSubscribers'])->name('subscribers.export');

    // Ders eki indirme: private disk, imzalı olmayan ama yetki denetimli
    Route::get('/ekler/{attachment}', [CurriculumController::class, 'download'])->name('attachment.download');

    // LMS genişletmeleri (ayrı dosyalar)
    require __DIR__.'/lms/admin-courses.php';
    require __DIR__.'/lms/admin-course-builder.php';
    require __DIR__.'/lms/admin-quizzes.php';
    require __DIR__.'/lms/admin-curriculum.php';
    require __DIR__.'/lms/admin-sessions.php';
    require __DIR__.'/lms/admin-certificates.php';
    require __DIR__.'/lms/admin-imports.php';
    require __DIR__.'/lms/admin-sales.php';
    require __DIR__.'/lms/admin-community.php';
    require __DIR__.'/lms/admin-consulting.php';
    require __DIR__.'/lms/admin-booking.php';
    require __DIR__.'/lms/admin-content.php';
});

<?php

use App\Actions\Checkout\CompleteOrder;
use App\Actions\Earnings\DistributePool;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Earning;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Order;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Review;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Learning\CertificatePdf;
use App\Support\InstructorSplit;
use Database\Seeders\ProductionSeeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-24 10:00:00', 'Asia/Famagusta'));
    $this->seed(ProductionSeeder::class);
    $this->admin = User::factory()->create(['name' => 'Yönetici Kişi'])->assignRole('yonetici');
    $this->lead = User::factory()->create(['name' => 'Ece Demir', 'email' => 'ece@ornek.test'])->assignRole('egitmen');
    $this->co = User::factory()->create(['name' => 'Murat Kaya', 'email' => 'murat@ornek.test'])->assignRole('egitmen');
    $this->third = User::factory()->create(['name' => 'Selin Aksoy'])->assignRole('egitmen');
    $this->outsider = User::factory()->create(['name' => 'Dış Eğitmen'])->assignRole('egitmen');
    $this->student = User::factory()->create()->assignRole('ogrenci');
    app(App\Support\Settings::class)->set('commission.manager_user_id', $this->admin->id);
});

function miCourse(array $instructorIds, array $attrs = []): Course
{
    $course = Course::factory()->create(['instructor_id' => $instructorIds[0]] + $attrs);
    $course->syncInstructors($instructorIds);

    return $course->refresh();
}

function miSell(object $product, int $total): Order
{
    $order = Order::factory()->create(['user_id' => test()->student->id, 'subtotal' => $total, 'discount_total' => 0, 'total' => $total]);
    $order->items()->create(['purchasable_type' => $product->getMorphClass(), 'purchasable_id' => $product->id, 'title' => 'Kalem', 'unit_price' => $total, 'total' => $total]);
    app(CompleteOrder::class)->handle($order, 'fake', 'R'.$order->id, $total);

    return $order->refresh();
}

function miBasics(array $over = []): array
{
    return $over + ['kind' => 'online', 'title' => 'Ortak Kurs', 'summary' => 'Kısa özet', 'instructors_present' => '1'];
}

/* ---------------- Kurs Oluşturucu ---------------- */

it('oluşturucu birden çok eğitmeni sırasıyla kaydeder, ilk kişi sorumlu olur', function () {
    $this->actingAs($this->admin);
    $this->post('/yonetim/kurs-olusturucu', miBasics(['instructor_ids' => [$this->co->id, $this->lead->id]]))->assertSessionHasNoErrors();

    $course = Course::firstWhere('title', 'Ortak Kurs');
    expect($course->instructor_id)->toBe($this->co->id)
        ->and($course->instructors->pluck('id')->all())->toBe([$this->co->id, $this->lead->id]);

    // Sıra değişince sorumlu da değişir; kişi eklenir
    $this->put("/yonetim/kurs-olusturucu/{$course->id}/temel", miBasics(['instructor_ids' => [$this->lead->id, $this->co->id, $this->third->id]]))->assertSessionHasNoErrors();
    $course->refresh();
    expect($course->instructor_id)->toBe($this->lead->id)
        ->and($course->instructors->pluck('id')->all())->toBe([$this->lead->id, $this->co->id, $this->third->id]);

    $this->get("/yonetim/kurslar/{$course->id}")->assertOk()->assertSee('Eğitmenler')->assertSee('Sorumlu')->assertSee('Murat Kaya');
});

it('doğrulama: en az bir eğitmen, yalnız eğitmen rolü, en çok 10 kişi', function () {
    $this->actingAs($this->admin);
    $course = miCourse([$this->lead->id]);

    $this->put("/yonetim/kurs-olusturucu/{$course->id}/temel", miBasics())->assertSessionHasErrors(['instructor_ids' => __('En az bir eğitmen seçin.')]);
    $this->put("/yonetim/kurs-olusturucu/{$course->id}/temel", miBasics(['instructor_ids' => [$this->lead->id, $this->student->id]]))->assertSessionHasErrors('instructor_ids.1');

    $many = User::factory()->count(11)->create()->each->assignRole('egitmen');
    $this->put("/yonetim/kurs-olusturucu/{$course->id}/temel", miBasics(['instructor_ids' => $many->pluck('id')->all()]))->assertSessionHasErrors('instructor_ids');

    expect($course->fresh()->instructors->pluck('id')->all())->toBe([$this->lead->id]);
});

it('eğitmen ortak eğitmen ekleyip çıkarabilir ama kendini çıkaramaz', function () {
    $course = miCourse([$this->lead->id]);
    $this->actingAs($this->lead);

    $this->put("/yonetim/kurs-olusturucu/{$course->id}/temel", miBasics(['instructor_ids' => [$this->lead->id, $this->co->id]]))->assertSessionHasNoErrors();
    expect($course->fresh()->instructors->pluck('id')->all())->toBe([$this->lead->id, $this->co->id]);

    $this->put("/yonetim/kurs-olusturucu/{$course->id}/temel", miBasics(['instructor_ids' => [$this->co->id]]))->assertSessionHasErrors(['instructor_ids' => __('Kendinizi eğitmen listesinden çıkaramazsınız.')]);
    expect($course->fresh()->instructors->pluck('id')->all())->toBe([$this->lead->id, $this->co->id]);

    // Ortak eğitmen düzenleyebilir, sorumluyu çıkarabilir
    $this->actingAs($this->co)->put("/yonetim/kurs-olusturucu/{$course->id}/temel", miBasics(['instructor_ids' => [$this->co->id]]))->assertSessionHasNoErrors();
    expect($course->fresh()->instructor_id)->toBe($this->co->id);

    // Eğitmenin yeni kursuna kendisi atanır (seçici gönderilmese de)
    $this->actingAs($this->third)->post('/yonetim/kurs-olusturucu', ['kind' => 'online', 'title' => 'Selinin Kursu'])->assertSessionHasNoErrors();
    expect(Course::firstWhere('title', 'Selinin Kursu')->instructors->pluck('id')->all())->toBe([$this->third->id]);
});

/* ---------------- Erişim ve kapsam ---------------- */

it('ortak eğitmen kursu, oturumlarını, sınavlarını, yorum ve sorularını görür; dışarıdaki eğitmen göremez', function () {
    $course = miCourse([$this->lead->id, $this->co->id], ['title' => 'Paylaşılan Kurs']);
    $event = miCourse([$this->lead->id, $this->co->id], ['type' => 'in_person', 'title' => 'Paylaşılan Etkinlik']);
    $session = CourseSession::factory()->create(['course_id' => $event->id]);
    $quiz = Quiz::create(['course_id' => $course->id, 'title' => 'Ortak Sınav']);
    $review = Review::create(['user_id' => $this->student->id, 'course_id' => $course->id, 'rating' => 5, 'body' => 'Harika ortak kurs', 'status' => 'pending']);
    $question = Question::create(['user_id' => $this->student->id, 'course_id' => $course->id, 'body' => 'Ortak soru metni', 'status' => 'pending']);

    $this->actingAs($this->co);
    expect($this->co->can('update', $course))->toBeTrue()->and($this->co->can('attend', $event))->toBeTrue();
    $this->get("/yonetim/kurslar/{$course->id}")->assertOk();
    $this->get('/yonetim/kurslar')->assertOk()->assertSee('Paylaşılan Kurs');
    $this->get('/yonetim/oturumlar?durum=tumu')->assertOk()->assertSee('Paylaşılan Etkinlik');
    $this->get(route('admin.sessions.attendance', $session))->assertOk();
    $this->get('/yonetim/sinavlar')->assertOk()->assertSee('Ortak Sınav');
    $this->get(route('admin.quizzes.edit', $quiz))->assertOk();
    $this->get('/yonetim/yorumlar')->assertOk()->assertSee('Harika ortak kurs');
    $this->put(route('admin.reviews.update', $review), ['status' => 'approved'])->assertRedirect();
    $this->post(route('admin.questions.answer', $question), ['body' => 'Ortak yanıt'])->assertRedirect();
    expect($review->fresh()->status->value)->toBe('approved');

    $this->actingAs($this->outsider);
    expect($this->outsider->can('update', $course))->toBeFalse();
    $this->get("/yonetim/kurslar/{$course->id}")->assertForbidden();
    $this->get('/yonetim/kurslar')->assertOk()->assertDontSee('Paylaşılan Kurs');
    $this->get('/yonetim/oturumlar?durum=tumu')->assertOk()->assertDontSee('Paylaşılan Etkinlik');
    $this->get(route('admin.sessions.attendance', $session))->assertForbidden();
    $this->get('/yonetim/sinavlar')->assertOk()->assertDontSee('Ortak Sınav');
    $this->get(route('admin.quizzes.edit', $quiz))->assertForbidden();
    $this->get('/yonetim/yorumlar')->assertOk()->assertDontSee('Harika ortak kurs');
    $this->put(route('admin.reviews.update', $review), ['status' => 'rejected'])->assertForbidden();
    $this->post(route('admin.questions.answer', $question), ['body' => 'Yabancı yanıt'])->assertForbidden();
});

it('kursu olan (ortak dahil) eğitmenin rolü kaldırılamaz', function () {
    miCourse([$this->lead->id, $this->co->id]);
    $profile = InstructorProfile::create(['user_id' => $this->co->id, 'slug' => 'murat-kaya', 'is_public' => true]);

    $this->actingAs($this->admin)->delete(route('admin.instructors.destroy', $profile))->assertSessionHas('error');
    expect($this->co->fresh()->hasRole('egitmen'))->toBeTrue();
});

/* ---------------- Kazanç ---------------- */

it('kurs satışında eğitmen payı eşit bölünür, artan kuruş sorumluya; toplam tam', function () {
    $course = miCourse([$this->lead->id, $this->co->id, $this->third->id]);
    miSell($course, 1000_01); // eğitmen payı %70 = 700,00 (floor) → 233,34 + 233,33 + 233,33

    $rows = Earning::where('party', 'instructor')->pluck('amount', 'user_id');
    expect($rows->all())->toBe([$this->lead->id => 233_34, $this->co->id => 233_33, $this->third->id => 233_33])
        ->and(Earning::where('party', 'instructor')->sum('amount'))->toBe(700_00)
        ->and(Earning::sum('amount'))->toBe(1000_01)
        ->and(Earning::where('party', 'instructor')->pluck('course_id')->unique()->all())->toBe([$course->id]);
});

it('yönetici yüzdeleri girer; satış ve oturum satışı yüzdeye göre bölünür, toplam 100 olmalı', function () {
    $course = miCourse([$this->lead->id, $this->co->id], ['price' => 1000_00]);
    $this->actingAs($this->admin);
    $step = "/yonetim/kurs-olusturucu/{$course->id}/fiyat";
    $base = ['pricing' => 'paid', 'price' => '1000', 'instructor_shares_present' => '1'];

    $this->put($step, $base + ['instructor_shares' => [$this->lead->id => 70, $this->co->id => 20]])->assertSessionHasErrors('instructor_shares');
    $this->put($step, $base + ['instructor_shares' => [$this->lead->id => 70]])->assertSessionHasErrors('instructor_shares');
    $this->put($step, $base + ['instructor_shares' => [$this->lead->id => 75, $this->co->id => 25]])->assertSessionHasNoErrors();
    expect($course->instructors()->pluck('share_pct', 'users.id')->all())->toBe([$this->lead->id => 75, $this->co->id => 25]);
    $this->get("/yonetim/kurslar/{$course->id}?adim=fiyat")->assertOk()->assertSee('Eğitmen payının bölüşümü');

    miSell($course, 333_33); // eğitmen payı 233,33 → %25 = 58,33, sorumlu 175,00
    expect(Earning::where('party', 'instructor')->pluck('amount', 'user_id')->all())->toBe([$this->lead->id => 175_00, $this->co->id => 58_33]);

    $event = miCourse([$this->co->id, $this->lead->id], ['type' => 'in_person']);
    $event->setInstructorShares([$this->co->id => 40, $this->lead->id => 60]);
    $session = CourseSession::factory()->create(['course_id' => $event->id, 'price' => 500_00]);
    miSell($session, 500_00); // 350,00 → 140 / 210
    $last = Earning::where('party', 'instructor')->where('course_id', $event->id)->pluck('amount', 'user_id')->all();
    expect($last)->toBe([$this->co->id => 140_00, $this->lead->id => 210_00]);

    // Hepsi boş → eşit bölüşüme döner
    $this->put($step, $base + ['instructor_shares' => [$this->lead->id => '', $this->co->id => '']])->assertSessionHasNoErrors();
    expect($course->instructors()->pluck('share_pct')->filter()->all())->toBe([]);
});

it('kişi değişince yüzdeler eşit bölüşüme sıfırlanır', function () {
    $course = miCourse([$this->lead->id, $this->co->id]);
    $course->setInstructorShares([$this->lead->id => 80, $this->co->id => 20]);
    $course->syncInstructors([$this->co->id, $this->lead->id]); // yalnız sıra: korunur
    expect($course->instructors()->pluck('share_pct', 'users.id')->all())->toBe([$this->co->id => 20, $this->lead->id => 80]);

    $course->syncInstructors([$this->co->id, $this->lead->id, $this->third->id]);
    expect($course->instructors()->pluck('share_pct')->filter()->all())->toBe([]);
});

it('abonelik havuzu kursun eğitmenlerine bölünür', function () {
    $shared = miCourse([$this->lead->id, $this->co->id], ['in_subscription' => true]);
    $solo = miCourse([$this->third->id], ['in_subscription' => true]);
    $mk = fn (Course $c, int $n) => collect(range(1, $n))->each(fn () => LessonProgress::create(['user_id' => $this->student->id, 'lesson_id' => Lesson::factory()->create(['course_id' => $c->id])->id, 'completed_at' => now()]));
    $mk($shared, 2);
    $mk($solo, 2);

    miSell(SubscriptionPlan::factory()->create(['price' => 400_00]), 400_00); // havuz 280,00
    $this->travel(15)->days();
    LessonProgress::query()->update(['completed_at' => now()]);
    expect(app(DistributePool::class)->handle())->toBe(1);

    $got = Earning::where('kind', 'subscription')->where('party', 'instructor')->pluck('amount', 'user_id');
    expect($got[$this->third->id])->toBe(140_00)->and($got[$this->lead->id])->toBe(70_00)->and($got[$this->co->id])->toBe(70_00)
        ->and($got->sum())->toBe(280_00);
});

it('bölüşüm yardımcısı yüzde ve eşit bölüşümde kuruşu tam dağıtır', function () {
    expect(InstructorSplit::split(100, [[1, null], [2, null], [3, null]]))->toBe([1 => 34, 2 => 33, 3 => 33])
        ->and(InstructorSplit::split(999, [[1, 50], [2, 50]]))->toBe([1 => 500, 2 => 499])
        ->and(InstructorSplit::split(1000, [[1, 50], [2, 30]]))->toBe([1 => 500, 2 => 500]) // toplam 100 değil → eşit
        ->and(array_sum(InstructorSplit::weights([[1, null], [2, null], [3, null]])))->toBe(InstructorSplit::SCALE);
});

/* ---------------- Site, profil, sertifika ---------------- */

it('kurs ve etkinlik sayfası tüm eğitmenleri, profil sayfası ortak kursları gösterir', function () {
    InstructorProfile::create(['user_id' => $this->co->id, 'slug' => 'murat-kaya', 'is_public' => true]);
    $course = miCourse([$this->lead->id, $this->co->id], ['title' => 'Ortak Online']);
    $event = miCourse([$this->lead->id, $this->co->id], ['type' => 'in_person', 'title' => 'Ortak Etkinlik']);

    $this->get('/egitimler/'.$course->slug)->assertOk()->assertSeeInOrder(['Ece Demir', 'Murat Kaya'])->assertSee('/egitmenler/murat-kaya');
    $this->get('/etkinlikler/'.$event->slug)->assertOk()->assertSee('Ece Demir')->assertSee('Murat Kaya');

    $this->get('/egitmenler/murat-kaya')->assertOk()->assertSee('Ortak Online')->assertSee('Ortak Etkinlik');
    $this->get('/egitmenler')->assertOk()->assertSee('Murat Kaya');
});

it('sertifikada {egitmen} tüm eğitmen adlarını virgülle verir', function () {
    $course = miCourse([$this->lead->id, $this->co->id]);
    expect(app(CertificatePdf::class)->sampleData($course)['egitmen'])->toBe('Ece Demir, Murat Kaya');

    $certificate = App\Models\Certificate::create(['user_id' => $this->student->id, 'course_id' => $course->id, 'number' => 'MP-2026-000001', 'verification_code' => 'KOD123456789', 'issued_at' => now()]);
    expect(app(CertificatePdf::class)->data($certificate->fresh())['egitmen'])->toBe('Ece Demir, Murat Kaya');
});

/* ---------------- İçe aktarma ---------------- */

it('içe aktarmada Eğitmen sütunu birden çok e-posta kabul eder; ilk e-posta sorumlu', function () {
    $disk = sys_get_temp_dir().DIRECTORY_SEPARATOR.'morfik-mi-'.uniqid();
    Storage::set('local', Storage::build(['driver' => 'local', 'root' => $disk]));
    Notification::fake();
    $this->actingAs($this->admin);

    $csv = "\xEF\xBB\xBF".implode("\r\n", [
        'Kurs;Adres;Bölüm;Ders;Eğitmen',
        'Ortak Aktarım;ortak-aktarim;Giriş;Merhaba;murat@ornek.test; ece@ornek.test',
        'Bozuk Aktarım;bozuk-aktarim;Giriş;Merhaba;ece@ornek.test, yok@ornek.test',
    ])."\r\n";
    // ";" ayraçlı dosyada çok e-postalı hücre tırnak içinde
    $csv = str_replace('murat@ornek.test; ece@ornek.test', '"murat@ornek.test; ece@ornek.test"', $csv);
    $csv = str_replace('ece@ornek.test, yok@ornek.test', '"ece@ornek.test, yok@ornek.test"', $csv);

    $response = $this->post(route('admin.imports.upload', 'kurslar'), ['file' => UploadedFile::fake()->createWithContent('veri.csv', $csv)]);
    $response->assertSessionHasNoErrors()->assertRedirect();
    preg_match('~/onizleme/([A-Za-z0-9]{40})~', (string) $response->headers->get('Location'), $m);
    $this->get(route('admin.imports.preview', $m[1]))->assertOk()->assertSee('yok@ornek.test');
    $this->post(route('admin.imports.commit', $m[1]))->assertRedirect();

    $course = Course::where('slug', 'ortak-aktarim')->firstOrFail();
    expect($course->instructor_id)->toBe($this->co->id)
        ->and($course->instructors->pluck('id')->all())->toBe([$this->co->id, $this->lead->id])
        ->and(Course::where('slug', 'bozuk-aktarim')->exists())->toBeFalse();

    (new Filesystem)->deleteDirectory($disk);
});

/* ---------------- Geçiş ---------------- */

it('geçiş mevcut tek eğitmeni listeye aktarır', function () {
    $course = Course::factory()->create(['instructor_id' => $this->lead->id]);
    $empty = Course::factory()->create(['instructor_id' => null]);
    DB::table('course_instructor')->delete();

    $migration = require database_path('migrations/2026_12_29_100001_create_course_instructor_table.php');
    $migration->down();
    $migration->up();

    expect(DB::table('course_instructor')->where('course_id', $course->id)->get(['user_id', 'sort_order', 'share_pct'])->map(fn ($r) => (array) $r)->all())
        ->toBe([['user_id' => $this->lead->id, 'sort_order' => 0, 'share_pct' => null]])
        ->and(DB::table('course_instructor')->where('course_id', $empty->id)->exists())->toBeFalse()
        ->and($course->fresh()->hasInstructor($this->lead))->toBeTrue();
});

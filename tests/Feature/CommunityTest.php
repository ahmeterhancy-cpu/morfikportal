<?php

use App\Actions\Certificates\IssueCertificate;
use App\Models\Certificate;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Learning\CourseAccess;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->teacher = User::factory()->create()->assignRole('egitmen');
    $this->assistant = User::factory()->create()->assignRole('asistan');
    $this->student = User::factory()->create(['name' => 'Ayşe Çağlar'])->assignRole('ogrenci');
    $this->course = Course::factory()->create(['instructor_id' => $this->teacher->id]);
});

function finishCourse(User $user, Course $course): void
{
    Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id, 'source' => 'purchase', 'status' => 'active']);
    $lesson = Lesson::factory()->create(['course_id' => $course->id]);
    test()->actingAs($user)->postJson('/panel/dersler/'.$lesson->id.'/tamamla')->assertOk();
}

// ---------- Sertifika ----------
it('kursu bitiren öğrenciye sertifika düzenli numarayla verilir, tekrar verilmez', function () {
    finishCourse($this->student, $this->course);

    $c = Certificate::first();
    expect($c->user_id)->toBe($this->student->id)->and($c->number)->toBe(sprintf('MP-%s-%06d', now()->format('Y'), $c->id))->and($c->verification_code)->toHaveLength(12);

    expect(app(IssueCertificate::class)->handle($this->student, $this->course)->id)->toBe($c->id)->and(Certificate::count())->toBe(1);
});

it('modül kapalıysa veya kurs sertifika vermiyorsa otomatik sertifika yok; elle verilebilir', function () {
    $off = Course::factory()->create(['certificate_enabled' => false]);
    finishCourse($this->student, $off);
    expect(Certificate::count())->toBe(0);

    config(['morfik.features.certificates' => false]);
    finishCourse($this->student, $this->course);
    expect(Certificate::count())->toBe(0);

    expect(app(IssueCertificate::class)->handle($this->student, $this->course, force: true))->not->toBeNull();
});

it('etkinliğe katılan (yoklama) öğrenci sertifika alır', function () {
    $event = Course::factory()->inPerson()->create(['instructor_id' => $this->teacher->id]);
    $session = CourseSession::factory()->create(['course_id' => $event->id]);
    $ticket = Ticket::create(['user_id' => $this->student->id, 'course_session_id' => $session->id, 'code' => 'ABC123']);

    $this->actingAs($this->assistant)->post('/yonetim/biletler/'.$ticket->id.'/giris');

    expect(Certificate::where('user_id', $this->student->id)->where('course_id', $event->id)->exists())->toBeTrue();
});

it('sertifika PDF üretilir, saklanır ve yalnız sahibi indirir; doğrulama kodu çalışır', function () {
    Storage::fake('local');
    finishCourse($this->student, $this->course);
    $c = Certificate::first();

    $this->get('/panel/sertifikalarim')->assertOk()->assertSee($this->course->title)->assertSee($c->number);
    $response = $this->get('/panel/sertifikalarim/'.$c->id.'/indir')->assertOk();
    Storage::disk('local')->assertExists($c->fresh()->pdf_path);
    expect(Storage::disk('local')->get($c->fresh()->pdf_path))->toStartWith('%PDF');

    $this->actingAs(User::factory()->create())->get('/panel/sertifikalarim/'.$c->id.'/indir')->assertNotFound();
    $this->get('/sertifika-dogrula?kod='.$c->verification_code)->assertSee('Sertifika geçerli');
});

it('yönetim: elle sertifika ver, ara, indir, iptal et (iptal yalnız yönetici)', function () {
    Storage::fake('local');
    $this->actingAs($this->admin);

    $this->post('/yonetim/sertifikalar', ['email' => 'yok@example.com', 'course_id' => $this->course->id])->assertSessionHasErrors('email');
    $this->post('/yonetim/sertifikalar', ['email' => $this->student->email, 'course_id' => $this->course->id])->assertSessionHas('status');
    $c = Certificate::first();

    $this->get('/yonetim/sertifikalar?q=Çağlar')->assertSee($c->number);
    $this->get('/yonetim/sertifikalar?q=yokboyle')->assertDontSee($c->number);
    $this->get('/yonetim/sertifikalar/'.$c->id.'/indir')->assertOk();

    $this->actingAs($this->teacher)->delete('/yonetim/sertifikalar/'.$c->id)->assertForbidden();
    $this->actingAs($this->assistant)->get('/yonetim/sertifikalar')->assertForbidden();
    $this->actingAs($this->admin)->delete('/yonetim/sertifikalar/'.$c->id);
    expect(Certificate::count())->toBe(0);
});

// ---------- Abonelik ----------
it('yönetim: plan oluştur, kapsanan kurs seç, güncelle; aboneli plan silinmez pasife alınır', function () {
    $this->actingAs($this->admin);
    $this->post('/yonetim/abonelikler', ['name' => 'Gümüş Plan', 'period' => 'yearly', 'price' => '3.000', 'is_active' => '1', 'courses' => [$this->course->id]])->assertSessionHasNoErrors();

    $plan = SubscriptionPlan::where('name', 'Gümüş Plan')->firstOrFail();
    expect($plan->price)->toBe(300000)->and($plan->slug)->toBe('gumus-plan')->and($plan->courses)->toHaveCount(1)->and($plan->is_active)->toBeTrue();

    $this->put('/yonetim/abonelikler/'.$plan->id, ['name' => 'Gümüş', 'period' => 'monthly', 'price' => '250', 'includes_all_courses' => '1', 'is_active' => '0'])->assertSessionHasNoErrors();
    expect($plan->fresh()->includes_all_courses)->toBeTrue()->and($plan->fresh()->is_active)->toBeFalse()->and($plan->fresh()->courses)->toHaveCount(0);

    Subscription::create(['user_id' => $this->student->id, 'subscription_plan_id' => $plan->id, 'starts_at' => now(), 'ends_at' => now()->addMonth()]);
    $this->delete('/yonetim/abonelikler/'.$plan->id);
    expect(SubscriptionPlan::find($plan->id))->not->toBeNull();

    $this->actingAs($this->teacher)->get('/yonetim/abonelikler')->assertForbidden();
});

it('yönetim: abone süresi uzatılır ve sonlandırılır; sonlandırılan erişimi kaybeder', function () {
    $plan = SubscriptionPlan::factory()->create(['includes_all_courses' => true]);
    $sub = Subscription::create(['user_id' => $this->student->id, 'subscription_plan_id' => $plan->id, 'starts_at' => now(), 'ends_at' => now()->addDays(10)]);
    $this->actingAs($this->admin);

    $this->post('/yonetim/abonelikler/aboneler/'.$sub->id, ['gun' => 20]);
    expect($sub->fresh()->ends_at->diffInDays(now(), true))->toBeBetween(29, 30);
    expect(app(CourseAccess::class)->canAccess($this->student, $this->course))->toBeTrue();

    $this->post('/yonetim/abonelikler/aboneler/'.$sub->id, ['islem' => 'iptal']);
    expect(app(CourseAccess::class)->canAccess($this->student, $this->course))->toBeFalse();
});

it('öğrenci aboneliğim: aktif plan görünür, iptal sonrası süre sonuna kadar erişim sürer', function () {
    $plan = SubscriptionPlan::factory()->create(['name' => 'Altın', 'includes_all_courses' => true]);
    $sub = Subscription::create(['user_id' => $this->student->id, 'subscription_plan_id' => $plan->id, 'starts_at' => now(), 'ends_at' => now()->addDays(15)]);
    $this->actingAs($this->student);

    $this->get('/panel/abonelik')->assertSee('Altın')->assertSee('Aktif');
    $this->post('/panel/abonelik/'.$sub->id.'/iptal')->assertSessionHas('status');
    $this->get('/panel/abonelik')->assertSee('Yenilenmeyecek');
    expect(app(CourseAccess::class)->canAccess($this->student, $this->course))->toBeTrue();

    $this->actingAs(User::factory()->create())->post('/panel/abonelik/'.$sub->id.'/iptal')->assertNotFound();
});

// ---------- Kupon ----------
it('yönetim: kupon oluştur (kod büyük harf, TL → kuruş), doğrula, güncelle; kullanılmış kupon pasife alınır', function () {
    $this->actingAs($this->admin);
    $base = ['code' => 'yaz10', 'type' => 'percent', 'value' => '15', 'scope' => 'course', 'scope_ids' => [$this->course->id], 'min_amount' => '100', 'max_uses' => 5, 'is_active' => '1'];

    $this->post('/yonetim/kuponlar', $base)->assertSessionHasNoErrors();
    $c = Coupon::first();
    expect($c->code)->toBe('YAZ10')->and($c->value)->toBe(15)->and($c->min_amount)->toBe(10000)->and($c->scope_ids)->toBe([$this->course->id]);

    $this->post('/yonetim/kuponlar', ['code' => 'YAZ10'] + $base)->assertSessionHasErrors('code');
    $this->post('/yonetim/kuponlar', ['code' => 'BOZUK KOD!'] + $base)->assertSessionHasErrors('code');
    $this->post('/yonetim/kuponlar', ['code' => 'YUZYIRMI', 'value' => '120'] + $base)->assertSessionHasErrors('value');

    $this->put('/yonetim/kuponlar/'.$c->id, ['type' => 'fixed', 'value' => '50,50', 'scope' => 'all'] + $base);
    expect($c->fresh()->value)->toBe(5050)->and($c->fresh()->scope_ids)->toBeNull();

    $c->update(['used_count' => 2]);
    $this->delete('/yonetim/kuponlar/'.$c->id);
    expect(Coupon::find($c->id)->is_active)->toBeFalse();
    $this->actingAs($this->teacher)->get('/yonetim/kuponlar')->assertForbidden();
});

// ---------- Yorum ve soru ----------
it('yalnız erişimi olan öğrenci yorum ve soru yazar; yorum moderasyondan sonra yayınlanır', function () {
    $this->actingAs($this->student)->post('/panel/egitimlerim/'.$this->course->id.'/yorum', ['rating' => 5, 'body' => 'Harika'])->assertForbidden();

    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'source' => 'purchase', 'status' => 'active']);
    $this->post('/panel/egitimlerim/'.$this->course->id.'/yorum', ['rating' => 9])->assertSessionHasErrors('rating');
    $this->post('/panel/egitimlerim/'.$this->course->id.'/yorum', ['rating' => 5, 'body' => 'Harika kurs'])->assertSessionHas('status');
    $this->post('/panel/egitimlerim/'.$this->course->id.'/yorum', ['rating' => 4, 'body' => 'Güncelledim']); // tek yorum, güncellenir ve yeniden bekler
    expect(Review::count())->toBe(1)->and(Review::first()->status->value)->toBe('pending');

    $this->get('/egitimler/'.$this->course->slug)->assertDontSee('Güncelledim');

    $this->actingAs($this->assistant)->get('/yonetim/yorumlar')->assertSee('Güncelledim');
    $this->put('/yonetim/yorumlar/'.Review::first()->id, ['status' => 'approved']);
    $this->get('/egitimler/'.$this->course->slug)->assertSee('Güncelledim');
});

it('soru: yanıtlanınca yayınlanır ve kurs sayfasında görünür; eğitmen yalnız kendi kursunun sorusunu görür', function () {
    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'source' => 'purchase', 'status' => 'active']);
    $mine = $this->actingAs($this->student)->post('/panel/egitimlerim/'.$this->course->id.'/soru', ['body' => 'Bu konuyu nasıl çalışmalıyım?'])->assertSessionHas('status');
    $q = Question::first();

    $foreignCourse = Course::factory()->create();
    $foreign = Question::create(['user_id' => $this->student->id, 'course_id' => $foreignCourse->id, 'body' => 'Başka hocanın sorusu', 'status' => 'pending']);

    $this->actingAs($this->teacher)->get('/yonetim/sorular')->assertSee('Bu konuyu nasıl')->assertDontSee('Başka hocanın sorusu');
    $this->post('/yonetim/sorular/'.$foreign->id.'/yanit', ['body' => 'x'])->assertForbidden();

    $this->get('/egitimler/'.$this->course->slug)->assertDontSee('Soru-Cevap');
    $this->post('/yonetim/sorular/'.$q->id.'/yanit', ['body' => 'Önce temel dersleri izleyin.'])->assertSessionHas('status');
    expect($q->fresh()->status->value)->toBe('approved');
    $this->get('/egitimler/'.$this->course->slug)->assertSee('Soru-Cevap')->assertSee('Önce temel dersleri izleyin.');

    $this->actingAs($this->admin)->put('/yonetim/sorular/'.$foreign->id, ['status' => 'rejected']);
    expect($foreign->fresh()->status->value)->toBe('rejected');
});

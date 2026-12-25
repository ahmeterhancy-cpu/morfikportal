<?php

use App\Actions\Booking\BookAppointment;
use App\Actions\Checkout\CompleteOrder;
use App\Actions\Enrollments\EnrollInFreeCourse;
use App\Actions\Enrollments\GrantCourseAccess;
use App\Actions\Orders\RefundOrder;
use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\AvailabilityRule;
use App\Models\ConsultingCredit;
use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\InstructorProfile;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Events\SessionCalendar;
use App\Services\Events\SessionDays;
use App\Support\Navigation;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/* Eğitimlerde takvim: oturum ay takvimi (A), kursla birebir görüşme hakkı (B), eğitmen müsaitliği ve profilden randevu (C). */

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->travelTo(Carbon::parse('2030-01-07 08:00')); // Pazartesi
    Notification::fake();
    $this->lead = User::factory()->create(['name' => 'Ece Demir'])->assignRole('egitmen');
    $this->co = User::factory()->create(['name' => 'Murat Kaya'])->assignRole('egitmen');
    $this->outsider = User::factory()->create(['name' => 'Dış Eğitmen'])->assignRole('egitmen');
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->student = User::factory()->create(['name' => 'Ayşe Yılmaz'])->assignRole('ogrenci');
    foreach ([$this->lead, $this->co, $this->outsider] as $t) {
        AvailabilityRule::create(['instructor_id' => $t->id, 'weekday' => 2, 'start_time' => '10:00', 'end_time' => '13:00', 'slot_minutes' => 60]); // Salı
    }
});

function tcCourse(array $attrs = [], array $instructors = []): Course
{
    $instructors = $instructors ?: [test()->lead->id, test()->co->id];
    $course = Course::factory()->create(array_merge(['instructor_id' => $instructors[0], 'meeting_credits' => 2, 'meeting_minutes' => 45, 'meeting_instructors' => 'all', 'meeting_validity_days' => 30], $attrs));
    $course->syncInstructors($instructors);

    return $course->refresh();
}

function tcSell(object $product, int $total = 1000_00, ?User $buyer = null): Order
{
    $order = Order::factory()->create(['user_id' => ($buyer ?? test()->student)->id, 'subtotal' => $total, 'discount_total' => 0, 'total' => $total, 'payment_method' => 'bank_transfer']);
    $order->items()->create(['purchasable_type' => $product->getMorphClass(), 'purchasable_id' => $product->id, 'title' => 'Kalem', 'unit_price' => $total, 'total' => $total]);
    app(CompleteOrder::class)->handle($order, 'fake', 'R'.$order->id, $total);

    return $order->refresh();
}

function tcProfile(User $user, string $slug): InstructorProfile
{
    return InstructorProfile::create(['user_id' => $user->id, 'slug' => $slug, 'is_public' => true]);
}

// --- A: oturum takvimi ---

it('takvim verisi çok günlü oturumu her gününde gösterir; 3+ oturumda varsayılan takvim', function () {
    $event = Course::factory()->inPerson()->create(['instructor_id' => $this->lead->id, 'title' => 'Kamp Eğitimi']);
    $multi = CourseSession::factory()->create(['course_id' => $event->id, 'starts_at' => '2030-01-10 10:00', 'ends_at' => '2030-01-10 17:00']);
    app(SessionDays::class)->sync($multi, [
        ['starts_at' => Carbon::parse('2030-01-10 10:00'), 'ends_at' => Carbon::parse('2030-01-10 17:00')],
        ['starts_at' => Carbon::parse('2030-01-11 10:00'), 'ends_at' => Carbon::parse('2030-01-11 17:00')],
        ['starts_at' => Carbon::parse('2030-01-12 09:00'), 'ends_at' => Carbon::parse('2030-01-12 12:00')],
    ]);
    $single = CourseSession::factory()->create(['course_id' => $event->id, 'starts_at' => '2030-02-03 19:00', 'ends_at' => '2030-02-03 22:00']);

    $sessions = CourseSession::with('days')->whereIn('id', [$multi->id, $single->id])->orderBy('starts_at')->get();
    $cal = app(SessionCalendar::class)->build($sessions);

    expect($cal['dates'])->toBe(['2030-01-10', '2030-01-11', '2030-01-12', '2030-02-03'])
        ->and($cal['sessions'][$multi->id])->toBe(['2030-01-10', '2030-01-11', '2030-01-12'])
        ->and($cal['sessions'][$single->id])->toBe(['2030-02-03'])
        ->and($cal['view'])->toBe('list');

    CourseSession::factory()->create(['course_id' => $event->id, 'starts_at' => '2030-02-10 10:00', 'ends_at' => '2030-02-10 12:00']);
    expect(app(SessionCalendar::class)->build(CourseSession::with('days')->where('course_id', $event->id)->get())['view'])->toBe('calendar');

    $this->get('/etkinlikler/'.$event->slug)->assertOk()
        ->assertSee('Takvim')->assertSee('Liste')->assertSee('2030-01-11')->assertSee('Oturum takvimi')
        ->assertSee('monthCalendar(', false);
});

it('dolu oturum takvim kartında bekleme listesi, boşta kalan yer sayısı gösterir', function () {
    $event = Course::factory()->inPerson()->create(['instructor_id' => $this->lead->id]);
    $full = CourseSession::factory()->create(['course_id' => $event->id, 'starts_at' => '2030-01-15 10:00', 'ends_at' => '2030-01-15 12:00', 'capacity' => 1, 'waitlist_enabled' => true]);
    CourseSession::factory()->create(['course_id' => $event->id, 'starts_at' => '2030-01-16 10:00', 'ends_at' => '2030-01-16 12:00', 'capacity' => 12]);
    Ticket::create(['user_id' => User::factory()->create()->id, 'course_session_id' => $full->id, 'code' => 'TCFULL0001', 'status' => 'valid']);

    $this->get('/etkinlikler/'.$event->slug)->assertOk()
        ->assertSee('Kontenjan doldu')->assertSee('Bekleme listesine katıl')->assertSee('12 yer kaldı')->assertSee('Sepete ekle');
});

it('tek oturumda takvim geçişi gösterilmez', function () {
    $event = Course::factory()->inPerson()->create(['instructor_id' => $this->lead->id]);
    CourseSession::factory()->create(['course_id' => $event->id, 'starts_at' => '2030-01-15 10:00', 'ends_at' => '2030-01-15 12:00']);

    $this->get('/etkinlikler/'.$event->slug)->assertOk()->assertSee('Tarih seçin')->assertDontSee('Oturum takvimi');
});

// --- B: kursla birebir görüşme hakkı ---

it('Kurs Oluşturucu 3. adımda görüşme hakkı kaydedilir', function () {
    $course = tcCourse(['meeting_credits' => 0, 'meeting_minutes' => null]);
    $this->actingAs($this->admin)->get($course->builderUrl('fiyat'))->assertOk()->assertSee('Birebir görüşme hakkı')->assertSee('Yalnız sorumlu eğitmen');

    $this->put(route('admin.builder.update', ['course' => $course->id, 'step' => 'fiyat']), [
        'pricing' => 'paid', 'price' => '1.000', 'intent' => 'save',
        'meeting_credits' => '3', 'meeting_minutes' => '30', 'meeting_instructors' => 'lead', 'meeting_validity_days' => '60',
    ])->assertSessionHasNoErrors();
    $course->refresh();
    expect($course->meeting_credits)->toBe(3)->and($course->meeting_minutes)->toBe(30)
        ->and($course->meeting_instructors->value)->toBe('lead')->and($course->meeting_validity_days)->toBe(60)
        ->and($course->meetingInstructorIds())->toBe([$this->lead->id]);

    $this->put(route('admin.builder.update', ['course' => $course->id, 'step' => 'fiyat']), ['pricing' => 'paid', 'price' => '1.000', 'intent' => 'save', 'meeting_credits' => '11'])
        ->assertSessionHasErrors('meeting_credits');
});

it('satın alma kursa ve eğitmenlerine bağlı N hak verir; ücretsiz kayıt ve elle erişim de; iade kullanılmamışı sıfırlar', function () {
    $course = tcCourse();
    $order = tcSell($course);

    $credit = ConsultingCredit::where('user_id', $this->student->id)->where('course_id', $course->id)->sole();
    expect($credit->total)->toBe(2)->and($credit->remaining)->toBe(2)->and($credit->durationMinutes())->toBe(45)
        ->and($credit->consulting_package_id)->toBeNull()->and($credit->order_item_id)->toBe($order->items->first()->id)
        ->and($credit->expires_at->format('Y-m-d'))->toBe('2030-02-06')
        ->and($credit->instructorIds())->toBe([$this->lead->id, $this->co->id])
        ->and($credit->allowsInstructor($this->outsider))->toBeFalse();

    // Ücretsiz kayıt
    $free = tcCourse(['price' => 0, 'is_free' => true, 'meeting_credits' => 1]);
    app(EnrollInFreeCourse::class)->handle($this->student, $free);
    app(EnrollInFreeCourse::class)->handle($this->student, $free);
    expect(ConsultingCredit::where('course_id', $free->id)->count())->toBe(1);

    // Elle erişim (tekrar verilince çoğalmaz)
    $manual = tcCourse(['meeting_credits' => 3]);
    $other = User::factory()->create()->assignRole('ogrenci');
    app(GrantCourseAccess::class)->handle($other, $manual);
    app(GrantCourseAccess::class)->handle($other, $manual->id);
    expect(ConsultingCredit::where('user_id', $other->id)->where('course_id', $manual->id)->sole()->total)->toBe(3);

    // Görüşme hakkı olmayan kurs hak vermez
    tcSell(tcCourse(['meeting_credits' => 0]));
    expect(ConsultingCredit::where('user_id', $this->student->id)->count())->toBe(2);

    // Bir hak kullanılır, iade kalanı sıfırlar
    app(BookAppointment::class)->handle($this->student, $credit, $this->co, Carbon::parse('2030-01-08 10:00'));
    expect($credit->fresh()->remaining)->toBe(1);
    app(RefundOrder::class)->handle($order, $this->admin, 'test');
    expect($credit->fresh()->remaining)->toBe(0)->and(ConsultingCredit::where('course_id', $free->id)->sole()->remaining)->toBe(1);
});

it('hibrit eğitim oturum satın alımıyla da hak verir ve yönetimden erişim kaldırılınca elle verilen hak sıfırlanır', function () {
    $hybrid = tcCourse(['type' => 'hybrid', 'location' => 'Girne']);
    $session = CourseSession::factory()->create(['course_id' => $hybrid->id, 'starts_at' => '2030-01-20 10:00', 'ends_at' => '2030-01-20 12:00']);
    tcSell($session);
    expect(ConsultingCredit::where('user_id', $this->student->id)->where('course_id', $hybrid->id)->sole()->remaining)->toBe(2);

    $online = tcCourse();
    $enrollment = app(GrantCourseAccess::class)->handle($this->student, $online);
    $this->actingAs($this->admin)->delete(route('admin.students.revoke', [$this->student, $enrollment]))->assertSessionHas('status');
    expect(ConsultingCredit::where('course_id', $online->id)->sole()->remaining)->toBe(0);
});

it('kurs hakkı yalnız o kursun (kapsamdaki) eğitmenleriyle ve kendi süresiyle kullanılır', function () {
    $course = tcCourse();
    tcSell($course);
    $credit = ConsultingCredit::where('course_id', $course->id)->sole();
    $book = app(BookAppointment::class);

    expect(fn () => $book->handle($this->student, $credit->fresh(), $this->outsider, Carbon::parse('2030-01-08 10:00')))
        ->toThrow(InvalidArgumentException::class, 'seçilen eğitmenle kullanılamaz');

    $a = $book->handle($this->student, $credit->fresh(), $this->co, Carbon::parse('2030-01-08 10:00'));
    expect($a->ends_at->format('H:i'))->toBe('10:45')->and($a->mode)->toBe('online');
    expect(fn () => $book->handle($this->student, $credit->fresh(), $this->lead, Carbon::parse('2030-01-08 10:00'), 'in_person', 'Kıbrıs'))
        ->toThrow(InvalidArgumentException::class, 'yalnızca online');

    // Kapsam "yalnız sorumlu": ortak eğitmenle kullanılamaz
    $course->update(['meeting_instructors' => 'lead']);
    expect(fn () => $book->handle($this->student, $credit->fresh(), $this->co, Carbon::parse('2030-01-08 11:00')))
        ->toThrow(InvalidArgumentException::class, 'seçilen eğitmenle kullanılamaz');

    // Panel: eğitmen listesi kursun eğitmenleriyle sınırlı; izleme sayfası kalan hakkı gösterir
    $this->actingAs($this->student)->get('/panel/randevularim?kredi='.$credit->id)->assertOk()
        ->assertSee($course->title.' · birebir görüşme')->assertSee('Ece Demir')->assertDontSee('Dış Eğitmen')->assertSee('Müsait günler');
    $this->post('/panel/randevularim', ['credit' => $credit->id, 'instructor' => $this->outsider->id, 'start' => '2030-01-08 12:00'])->assertSessionHas('booking_error');

    $this->get('/panel/egitimlerim')->assertOk()->assertSee('Birebir görüşme: 1 / 2 hak kaldı');
    $this->get('/panel/egitimlerim/'.$course->slug.'/izle')->assertOk()->assertSee('Birebir görüşme')->assertSee('1 / 2 hak kaldı')->assertSee('randevularim?kredi='.$credit->id, false);
});

// --- C: eğitmen müsaitliği ve profilden randevu ---

it('eğitmen yalnız kendi müsaitliğini düzenler', function () {
    $foreign = AvailabilityRule::where('instructor_id', $this->co->id)->first();
    $foreignException = AvailabilityException::create(['instructor_id' => $this->co->id, 'date' => '2030-01-14', 'is_available' => false]);
    $this->actingAs($this->lead);

    $this->get('/yonetim/danismanlik/musaitlik?egitmen='.$this->co->id)->assertOk()->assertSee('Haftalık müsaitlik')->assertDontSee('Murat Kaya');
    expect(collect(Navigation::admin())->pluck('label'))->toContain('Müsaitliğim');

    // Başka eğitmen adına ekleme kendi adına yazılır
    $this->post('/yonetim/danismanlik/musaitlik', ['instructor_id' => $this->co->id, 'weekday' => 4, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'buffer_minutes' => 0])->assertSessionHasNoErrors();
    expect(AvailabilityRule::where('instructor_id', $this->lead->id)->where('weekday', 4)->exists())->toBeTrue()
        ->and(AvailabilityRule::where('instructor_id', $this->co->id)->where('weekday', 4)->exists())->toBeFalse();

    $this->put('/yonetim/danismanlik/musaitlik/'.$foreign->id, ['weekday' => 3, 'start_time' => '09:00', 'end_time' => '10:00', 'slot_minutes' => 60])->assertForbidden();
    $this->delete('/yonetim/danismanlik/musaitlik/'.$foreign->id)->assertForbidden();
    $this->delete('/yonetim/danismanlik/istisnalar/'.$foreignException->id)->assertForbidden();
    expect($foreign->fresh()->weekday)->toBe(2);

    // Profil randevu anahtarı: başkasının kimliği yok sayılır
    $mine = tcProfile($this->lead, 'ece-demir');
    $theirs = tcProfile($this->co, 'murat-kaya');
    $this->put(route('admin.consulting.booking-profile'), ['instructor_id' => $this->co->id, 'accepts_bookings' => '0'])->assertSessionHas('status');
    expect($mine->fresh()->accepts_bookings)->toBeFalse()->and($theirs->fresh()->accepts_bookings)->toBeTrue();

    // Öğrenci erişemez
    $this->actingAs($this->student)->get('/yonetim/danismanlik/musaitlik')->assertForbidden();
});

it('eğitmen profili: müsaitlik ve paket yoksa bölüm gizli; paket varsa görünür; hakkı olan öğrenci takvimden randevu alır', function () {
    AvailabilityRule::where('instructor_id', $this->lead->id)->delete();
    $profile = tcProfile($this->lead, 'ece-demir');

    $this->get('/egitmenler/ece-demir')->assertOk()->assertDontSee('id="randevu"', false);

    $package = ConsultingPackage::factory()->create(['title' => 'Ece ile Koçluk', 'instructor_id' => $this->lead->id, 'is_active' => true]);
    $this->get('/egitmenler/ece-demir')->assertOk()->assertSee('id="randevu"', false)->assertSee('Ece ile Koçluk')->assertDontSee('Giriş yap ');

    // Müsaitlik eklenince ziyaretçi giriş çağrısı görür
    AvailabilityRule::create(['instructor_id' => $this->lead->id, 'weekday' => 2, 'start_time' => '10:00', 'end_time' => '12:00', 'slot_minutes' => 60]);
    $this->get('/egitmenler/ece-demir')->assertSee('ile birebir görüşme için giriş yapın')->assertSee('/giris');

    // Hakkı olmayan öğrenci
    $this->actingAs($this->student)->get('/egitmenler/ece-demir')->assertSee('kullanabileceğiniz görüşme hakkınız yok');

    // Kurs hakkı olan öğrenci: takvim + saatler
    $course = tcCourse();
    tcSell($course);
    $credit = ConsultingCredit::where('course_id', $course->id)->sole();
    $this->get('/egitmenler/ece-demir')->assertOk()->assertSee('Müsait günler')->assertSee('10:00')->assertSee('Randevuyu onayla')->assertSee($course->title);

    $this->post(route('instructors.book', 'ece-demir'), ['credit' => $credit->id, 'start' => '2030-01-08 10:00'])
        ->assertRedirect('/panel/randevularim')->assertSessionHas('status');
    $a = Appointment::sole();
    expect($a->instructor_id)->toBe($this->lead->id)->and($a->consulting_credit_id)->toBe($credit->id)->and($credit->fresh()->remaining)->toBe(1);

    // Başkasının hakkı kullanılamaz
    $foreign = ConsultingCredit::create(['user_id' => User::factory()->create()->id, 'consulting_package_id' => $package->id, 'total' => 1, 'remaining' => 1]);
    $this->post(route('instructors.book', 'ece-demir'), ['credit' => $foreign->id, 'start' => '2030-01-08 11:00'])->assertNotFound();

    // Eğitmen kapatırsa bölüm kalkar
    $profile->update(['accepts_bookings' => false]);
    $this->get('/egitmenler/ece-demir')->assertDontSee('id="randevu"', false);
    $this->post(route('instructors.book', 'ece-demir'), ['credit' => $credit->id, 'start' => '2030-01-08 11:00'])->assertNotFound();
});

it('profilden kurs hakkı kapsam dışı eğitmenle kullanılamaz; aynı saate ikinci randevu engellenir', function () {
    tcProfile($this->outsider, 'dis-egitmen');
    tcProfile($this->co, 'murat-kaya');
    $course = tcCourse();
    tcSell($course);
    $credit = ConsultingCredit::where('course_id', $course->id)->sole();

    // Kapsam dışı eğitmenin profilinde bu hak listelenmez ve gönderilirse reddedilir
    $this->actingAs($this->student)->get('/egitmenler/dis-egitmen')->assertSee('kullanabileceğiniz görüşme hakkınız yok');
    $this->post(route('instructors.book', 'dis-egitmen'), ['credit' => $credit->id, 'start' => '2030-01-08 10:00'])
        ->assertRedirect()->assertSessionHas('booking_error');
    expect(Appointment::count())->toBe(0);

    // Çakışma: aynı eğitmen aynı saat, başka öğrenci (paket hakkı herhangi eğitmenle geçerli)
    $this->post(route('instructors.book', 'murat-kaya'), ['credit' => $credit->id, 'start' => '2030-01-08 10:00'])->assertSessionHas('status');
    $rival = User::factory()->create()->assignRole('ogrenci');
    $package = ConsultingPackage::factory()->create(['is_active' => true]);
    $rivalCredit = ConsultingCredit::create(['user_id' => $rival->id, 'consulting_package_id' => $package->id, 'total' => 1, 'remaining' => 1, 'expires_at' => now()->addDays(30)]);
    $this->actingAs($rival)->post(route('instructors.book', 'murat-kaya'), ['credit' => $rivalCredit->id, 'start' => '2030-01-08 10:00'])->assertSessionHas('booking_error');
    $this->post(route('instructors.book', 'murat-kaya'), ['credit' => $rivalCredit->id, 'start' => '2030-01-08 10:30'])->assertSessionHas('booking_error'); // aralığa denk gelen saat yok
    expect(Appointment::where('instructor_id', $this->co->id)->count())->toBe(1)->and($rivalCredit->fresh()->remaining)->toBe(1);

    // Çift kayıt DB'de de engelli (slot_key)
    expect(fn () => Appointment::create(['user_id' => $rival->id, 'instructor_id' => $this->co->id, 'starts_at' => Carbon::parse('2030-01-08 10:00'), 'ends_at' => Carbon::parse('2030-01-08 11:00'), 'status' => 'scheduled']))
        ->toThrow(\Illuminate\Database\QueryException::class);
});

it('randevu modülü kapalıyken rotalar 404 ve bölümler gizli', function () {
    $profile = tcProfile($this->lead, 'ece-demir');
    ConsultingPackage::factory()->create(['title' => 'Ece ile Koçluk', 'instructor_id' => $this->lead->id, 'is_active' => true]);
    $course = tcCourse();
    tcSell($course);
    $credit = ConsultingCredit::where('course_id', $course->id)->sole();
    config(['morfik.features.appointments' => false]);

    $this->get('/egitmenler/ece-demir')->assertOk()->assertDontSee('id="randevu"', false)->assertDontSee('Ece ile Koçluk');
    $this->get('/egitimler/'.$course->slug)->assertOk()->assertDontSee('birebir görüşme (45 dk)');
    $this->actingAs($this->student)->post(route('instructors.book', 'ece-demir'), ['credit' => $credit->id, 'start' => '2030-01-08 10:00'])->assertNotFound();
    $this->get('/panel/egitimlerim/'.$course->slug.'/izle')->assertOk()->assertDontSee('randevularim?kredi=', false);

    $this->actingAs($this->lead)->get('/yonetim/danismanlik/musaitlik')->assertNotFound();
    $this->put(route('admin.consulting.booking-profile'), ['accepts_bookings' => '0'])->assertNotFound();
    expect(collect(Navigation::admin())->pluck('label'))->not->toContain('Müsaitliğim');
    $this->get($course->builderUrl('fiyat'))->assertOk()->assertDontSee('Birebir görüşme hakkı');

    config(['morfik.features.appointments' => true]);
    $this->get('/egitimler/'.$course->slug)->assertSee('2 birebir görüşme (45 dk)');
    expect($profile->fresh()->accepts_bookings)->toBeTrue();
});

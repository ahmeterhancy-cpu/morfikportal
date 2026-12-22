<?php

use App\Actions\Booking\BookAppointment;
use App\Actions\Booking\CancelAppointment;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\AvailabilityRule;
use App\Models\ConsultingCredit;
use App\Models\ConsultingPackage;
use App\Models\User;
use App\Services\Booking\AvailabilityService;
use App\Services\Meeting\ManualMeetingProvider;
use App\Services\Meeting\MeetingManager;
use App\Services\Meeting\ZoomMeetingProvider;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->travelTo(Carbon::parse('2030-01-07 08:00')); // Pazartesi
    $this->teacher = User::factory()->create()->assignRole('egitmen');
    $this->student = User::factory()->create()->assignRole('ogrenci');
    $this->package = ConsultingPackage::factory()->create(['sessions_count' => 3, 'duration_minutes' => 60]);
    $this->credit = ConsultingCredit::create(['user_id' => $this->student->id, 'consulting_package_id' => $this->package->id, 'total' => 3, 'remaining' => 3, 'expires_at' => now()->addDays(90)]);
    AvailabilityRule::create(['instructor_id' => $this->teacher->id, 'weekday' => 2, 'start_time' => '10:00', 'end_time' => '13:00', 'slot_minutes' => 60]); // Salı
});

$tuesday = fn () => Carbon::parse('2030-01-08');

it('müsait saatler kuraldan üretilir; geçmiş ve çok yakın saatler elenir', function () use ($tuesday) {
    $slots = app(AvailabilityService::class)->slots($this->teacher, $tuesday(), 60);
    expect(collect($slots)->map->format('H:i')->all())->toBe(['10:00', '11:00', '12:00']);

    $this->travelTo(Carbon::parse('2030-01-08 05:00')); // 12 saat kuralı: 17:00'ye kadar alınamaz, hepsi elenir
    expect(app(AvailabilityService::class)->slots($this->teacher, $tuesday(), 60))->toBe([]);

    expect(app(AvailabilityService::class)->slots($this->teacher, Carbon::parse('2030-01-09'), 60))->toBe([]); // kuralsız gün
});

it('süre 90 dakikaysa pencereye sığmayan saat çıkmaz', function () use ($tuesday) {
    $slots = collect(app(AvailabilityService::class)->slots($this->teacher, $tuesday(), 90))->map->format('H:i')->all();
    expect($slots)->toBe(['10:00', '11:00']); // 12:00+90dk = 13:30 > 13:00
});

it('tüm gün kapalı, saat aralığı kapalı ve ek mesai istisnaları', function () use ($tuesday) {
    $svc = app(AvailabilityService::class);
    $fmt = fn ($d) => collect($svc->slots($this->teacher, $d, 60))->map->format('H:i')->all();

    $off = AvailabilityException::create(['instructor_id' => $this->teacher->id, 'date' => '2030-01-08', 'is_available' => false]);
    expect($fmt($tuesday()))->toBe([]);

    $off->update(['start_time' => '11:00', 'end_time' => '12:00']); // yalnız 11-12 kapalı
    expect($fmt($tuesday()))->toBe(['10:00', '12:00']);

    $off->delete();
    AvailabilityException::create(['instructor_id' => $this->teacher->id, 'date' => '2030-01-08', 'is_available' => true, 'start_time' => '15:00', 'end_time' => '16:00']);
    expect($fmt($tuesday()))->toBe(['10:00', '11:00', '12:00', '15:00']);
});

it('randevu alınca hak düşer, bağlantı ve slot kilidi oluşur; aynı saat ikinci kez alınamaz', function () use ($tuesday) {
    $start = $tuesday()->setTime(10, 0);
    $book = app(BookAppointment::class);

    $a = $book->handle($this->student, $this->credit, $this->teacher, $start);
    expect($this->credit->fresh()->remaining)->toBe(2)->and($a->ends_at->format('H:i'))->toBe('11:00')->and($a->status)->toBe(AppointmentStatus::Scheduled)->and($a->slot_key)->not->toBeNull();

    $other = User::factory()->create()->assignRole('ogrenci');
    $credit2 = ConsultingCredit::create(['user_id' => $other->id, 'consulting_package_id' => $this->package->id, 'total' => 1, 'remaining' => 1, 'expires_at' => now()->addDays(30)]);
    expect(fn () => $book->handle($other, $credit2, $this->teacher, $start))->toThrow(InvalidArgumentException::class);
    expect($credit2->fresh()->remaining)->toBe(1); // başarısız denemede hak düşmez

    // çakışan (10:30) saat de müsait değil
    expect(fn () => $book->handle($other, $credit2, $this->teacher, $tuesday()->setTime(10, 30)))->toThrow(InvalidArgumentException::class);
});

it('DB seviyesinde çift kayıt engellenir; iptal edilen saat yeniden alınabilir', function () use ($tuesday) {
    $start = $tuesday()->setTime(11, 0);
    $base = ['instructor_id' => $this->teacher->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour()];

    $first = Appointment::create($base + ['user_id' => $this->student->id]);
    expect(fn () => Appointment::create($base + ['user_id' => User::factory()->create()->id]))->toThrow(Illuminate\Database\QueryException::class);

    $first->update(['status' => AppointmentStatus::Cancelled]);
    expect($first->fresh()->slot_key)->toBeNull();
    expect(Appointment::create($base + ['user_id' => User::factory()->create()->id]))->not->toBeNull();
});

it('hak yoksa, süresi randevudan önce dolacaksa veya başkasının hakkıyla randevu alınamaz', function () use ($tuesday) {
    $book = app(BookAppointment::class);
    $start = $tuesday()->setTime(12, 0);

    $this->credit->update(['remaining' => 0]);
    expect(fn () => $book->handle($this->student, $this->credit->fresh(), $this->teacher, $start))->toThrow(InvalidArgumentException::class);

    $this->credit->update(['remaining' => 2, 'expires_at' => $start->copy()->subDay()]);
    expect(fn () => $book->handle($this->student, $this->credit->fresh(), $this->teacher, $start))->toThrow(InvalidArgumentException::class);

    $this->credit->update(['expires_at' => now()->addMonth()]);
    expect(fn () => $book->handle(User::factory()->create(), $this->credit->fresh(), $this->teacher, $start))->toThrow(InvalidArgumentException::class);

    config(['morfik.features.appointments' => false]);
    expect(fn () => $book->handle($this->student, $this->credit->fresh(), $this->teacher, $start))->toThrow(InvalidArgumentException::class);
});

it('iptal: 24 saat öncesi iade, sonrası iade yok; yönetici zorla iade eder; çift iptal olmaz', function () use ($tuesday) {
    $book = app(BookAppointment::class);
    $cancel = app(CancelAppointment::class);

    $early = $book->handle($this->student, $this->credit, $this->teacher, $tuesday()->setTime(10, 0)); // ~26 saat sonra
    expect($cancel->handle($early))->toBe('refunded')->and($this->credit->fresh()->remaining)->toBe(3);
    expect(fn () => $cancel->handle($early))->toThrow(InvalidArgumentException::class);

    $this->travelTo(Carbon::parse('2030-01-07 20:00')); // randevuya 14 saat var
    $late = $book->handle($this->student, $this->credit, $this->teacher, $tuesday()->setTime(10, 0));
    expect($cancel->handle($late))->toBe('forfeited')->and($this->credit->fresh()->remaining)->toBe(2);

    $again = $book->handle($this->student, $this->credit, $this->teacher, $tuesday()->setTime(11, 0));
    expect($cancel->handle($again, forceRefund: true))->toBe('refunded')->and($this->credit->fresh()->remaining)->toBe(2);
    expect($this->credit->fresh()->remaining)->toBeLessThanOrEqual($this->credit->total);
});

it('Zoom yapılandırılmışsa toplantı oluşturulur; hata olursa randevu bozulmaz', function () use ($tuesday) {
    config(['morfik.meeting.driver' => 'zoom', 'morfik.meeting.zoom' => ['account_id' => 'a', 'client_id' => 'c', 'client_secret' => 's']]);
    Cache::forget('zoom.token');
    Http::fake([
        'zoom.us/oauth/token' => Http::response(['access_token' => 'tok']),
        'api.zoom.us/v2/users/me/meetings' => Http::response(['id' => 987, 'join_url' => 'https://zoom.us/j/987']),
        'api.zoom.us/v2/meetings/987' => Http::response('', 204),
    ]);

    expect(MeetingManager::provider())->toBeInstanceOf(ZoomMeetingProvider::class);
    $a = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, $tuesday()->setTime(10, 0));
    expect($a->meeting_url)->toBe('https://zoom.us/j/987')->and($a->meeting_provider)->toBe('zoom')->and($a->meeting_external_id)->toBe('987');
    Http::assertSent(fn ($r) => str_contains($r->url(), '/users/me/meetings') && $r['timezone'] === 'Asia/Famagusta' && $r['duration'] === 60);

    app(CancelAppointment::class)->handle($a);
    Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_contains($r->url(), '/meetings/987'));

    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake(['*' => Http::response('hata', 500)]);
    Cache::forget('zoom.token');
    $b = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, $tuesday()->setTime(11, 0));
    expect($b->exists)->toBeTrue()->and($b->meeting_url)->toBeNull();
});

it('Zoom anahtarı yoksa elle sağlayıcıya düşer ve varsayılan bağlantı kullanılır', function () use ($tuesday) {
    config(['morfik.meeting.driver' => 'zoom', 'morfik.meeting.zoom' => ['account_id' => null, 'client_id' => null, 'client_secret' => null]]);
    expect(MeetingManager::provider())->toBeInstanceOf(ManualMeetingProvider::class);
    Http::fake();

    App\Models\Setting::create(['group' => 'appointments', 'key' => 'default_meeting_url', 'value' => 'https://meet.example.com/oda']);
    $a = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, $tuesday()->setTime(10, 0));

    expect($a->meeting_url)->toBe('https://meet.example.com/oda')->and($a->meeting_provider)->toBe('manual');
    Http::assertNothingSent();
});

it('görüşme bağlantısı başlamadan 15 dakika önce görünür', function () use ($tuesday) {
    $a = Appointment::create(['user_id' => $this->student->id, 'instructor_id' => $this->teacher->id, 'starts_at' => $tuesday()->setTime(10, 0), 'ends_at' => $tuesday()->setTime(11, 0), 'meeting_url' => 'https://x.test/j', 'status' => 'scheduled']);

    expect($a->linkVisible())->toBeFalse();
    $this->travelTo(Carbon::parse('2030-01-08 09:50'));
    expect($a->linkVisible())->toBeTrue();
    $this->travelTo(Carbon::parse('2030-01-08 11:01'));
    expect($a->linkVisible())->toBeFalse();
});

it('panel: randevu alma ekranı gün/saat gösterir ve randevu oluşturur; iptal çalışır; başkasının randevusu 404', function () use ($tuesday) {
    $this->actingAs($this->student);

    $this->get('/panel/randevularim')->assertOk()->assertSee('Yeni randevu');
    $page = $this->get('/panel/randevularim?kredi='.$this->credit->id.'&egitmen='.$this->teacher->id.'&tarih=2030-01-08')->assertOk();
    $page->assertSee('8 Oca')->assertSee('10:00')->assertSee('11:00')->assertSee('Randevuyu onayla');

    $this->post('/panel/randevularim', ['credit' => $this->credit->id, 'instructor' => $this->teacher->id, 'start' => '2030-01-08 10:00'])->assertRedirect('/panel/randevularim')->assertSessionHas('status');
    $this->get('/panel/randevularim')->assertSee('Yaklaşan randevular')->assertSee('2 / 3 hak kaldı');

    $this->post('/panel/randevularim', ['credit' => $this->credit->id, 'instructor' => $this->teacher->id, 'start' => '2030-01-08 10:00'])->assertSessionHas('booking_error');

    $appointment = Appointment::first();
    $this->actingAs(User::factory()->create())->post('/panel/randevularim/'.$appointment->id.'/iptal')->assertNotFound();
    $this->actingAs($this->student)->post('/panel/randevularim/'.$appointment->id.'/iptal')->assertSessionHas('status');
    expect($this->credit->fresh()->remaining)->toBe(3);
});

it('kapalı modülde randevu sayfaları 404', function () {
    config(['morfik.features.appointments' => false]);
    $this->actingAs($this->student)->get('/panel/randevularim')->assertNotFound();
    $this->actingAs(User::factory()->create()->assignRole('yonetici'))->get('/yonetim/danismanlik')->assertNotFound();
});

it('yönetim: paket oluştur/güncelle; satılmış paket silinmez pasife alınır; yalnız yönetici', function () {
    $admin = User::factory()->create()->assignRole('yonetici');
    $this->actingAs($this->teacher)->get('/yonetim/danismanlik/paketler')->assertForbidden();

    $this->actingAs($admin);
    $this->post('/yonetim/danismanlik/paketler', ['title' => 'Başlangıç Paketi', 'sessions_count' => 2, 'duration_minutes' => 45, 'price' => '2.500', 'validity_days' => 60])->assertSessionHasNoErrors();
    $new = ConsultingPackage::where('slug', 'baslangic-paketi')->first();
    expect($new->price)->toBe(250000)->and($new->is_active)->toBeFalse(); // onay kutusu gönderilmedi → pasif

    $this->delete('/yonetim/danismanlik/paketler/'.$new->id);
    expect(ConsultingPackage::find($new->id))->toBeNull();

    $this->delete('/yonetim/danismanlik/paketler/'.$this->package->id);
    expect($this->package->fresh()->is_active)->toBeFalse(); // kredisi var → silinmez
});

it('yönetim: müsaitlik kuralı ve istisna; eğitmen yalnız kendisine ekler; başkasının kuralını silemez', function () {
    $other = User::factory()->create()->assignRole('egitmen');
    $this->actingAs($this->teacher);

    $this->post('/yonetim/danismanlik/musaitlik', ['weekday' => 3, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 30, 'instructor_id' => $other->id])->assertSessionHasNoErrors();
    expect(AvailabilityRule::where('weekday', 3)->first()->instructor_id)->toBe($this->teacher->id);
    $this->post('/yonetim/danismanlik/musaitlik', ['weekday' => 3, 'start_time' => '12:00', 'end_time' => '09:00', 'slot_minutes' => 30])->assertSessionHasErrors('end_time');

    $foreign = AvailabilityRule::create(['instructor_id' => $other->id, 'weekday' => 4, 'start_time' => '10:00', 'end_time' => '11:00', 'slot_minutes' => 60]);
    $this->delete('/yonetim/danismanlik/musaitlik/'.$foreign->id)->assertForbidden();

    $this->post('/yonetim/danismanlik/istisnalar', ['date' => '2030-02-01', 'is_available' => '0'])->assertSessionHasNoErrors();
    $this->post('/yonetim/danismanlik/istisnalar', ['date' => '2030-02-02', 'is_available' => '1'])->assertSessionHasErrors('start_time');
    $this->get('/yonetim/danismanlik/musaitlik')->assertOk()->assertSee('Salı');
});

it('yönetim: randevu durumu/bağlantısı güncellenir, iptalde hak iade edilir; eğitmen yalnız kendi randevusunu yönetir', function () use ($tuesday) {
    $appointment = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, $tuesday()->setTime(10, 0));
    $otherTeacher = User::factory()->create()->assignRole('egitmen');

    $this->actingAs($otherTeacher)->put('/yonetim/danismanlik/randevular/'.$appointment->id, ['status' => 'completed'])->assertForbidden();

    $this->actingAs($this->teacher);
    $this->get('/yonetim/danismanlik')->assertOk()->assertSee($this->student->name);
    $this->put('/yonetim/danismanlik/randevular/'.$appointment->id, ['status' => 'scheduled', 'meeting_url' => 'https://x.test/oda', 'notes' => 'Not'])->assertSessionHasNoErrors();
    expect($appointment->fresh()->meeting_url)->toBe('https://x.test/oda');

    $this->travelTo(Carbon::parse('2030-01-08 09:00')); // randevuya 1 saat: normalde iade yok, yönetici iptali iade eder
    $this->post('/yonetim/danismanlik/randevular/'.$appointment->id.'/iptal', ['iade' => '1'])->assertSessionHas('status');
    expect($this->credit->fresh()->remaining)->toBe(3)->and($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);
});

it('yüz yüze randevu: şehir zorunlu ve pakette olmalı; toplantı bağlantısı oluşmaz', function () use ($tuesday) {
    $this->package->update(['delivery' => 'both', 'locations' => ['Kıbrıs', 'Ankara']]);
    $book = app(BookAppointment::class);

    expect(fn () => $book->handle($this->student, $this->credit->fresh(), $this->teacher, $tuesday()->setTime(10, 0), 'in_person', 'İzmir'))
        ->toThrow(InvalidArgumentException::class, 'şehri seçin');

    $a = $book->handle($this->student, $this->credit->fresh(), $this->teacher, $tuesday()->setTime(10, 0), 'in_person', 'Ankara');
    expect($a->mode)->toBe('in_person')->and($a->location)->toBe('Ankara')->and($a->meeting_url)->toBeNull();

    $b = $book->handle($this->student, $this->credit->fresh(), $this->teacher, $tuesday()->setTime(11, 0));
    expect($b->mode)->toBe('online')->and($b->location)->toBeNull();
});

it('yalnız online paket yüz yüze, yalnız yüz yüze paket online alınamaz', function () use ($tuesday) {
    $book = app(BookAppointment::class);
    expect(fn () => $book->handle($this->student, $this->credit->fresh(), $this->teacher, $tuesday()->setTime(10, 0), 'in_person', 'Kıbrıs'))
        ->toThrow(InvalidArgumentException::class, 'yalnızca online');

    $this->package->update(['delivery' => 'in_person', 'locations' => ['Kıbrıs']]);
    expect(fn () => $book->handle($this->student, $this->credit->fresh(), $this->teacher, $tuesday()->setTime(10, 0)))
        ->toThrow(InvalidArgumentException::class, 'yalnızca yüz yüze');
});

it('panel: yüz yüze paketi şekil seçimi gösterir; şekil gönderilmezse tek izinli şekil kullanılır', function () {
    $this->package->update(['delivery' => 'in_person', 'locations' => ['Kıbrıs']]);
    $this->actingAs($this->student)->get('/panel/randevularim?tarih=2030-01-08')->assertOk()->assertSee('Görüşme şekli');

    $this->post('/panel/randevularim', ['credit' => $this->credit->id, 'instructor' => $this->teacher->id, 'start' => '2030-01-08 10:00', 'location' => 'Kıbrıs'])
        ->assertRedirect('/panel/randevularim');
    expect(Appointment::first())->mode->toBe('in_person')->location->toBe('Kıbrıs');
    $this->get('/panel/randevularim')->assertSee('Yüz yüze (Kıbrıs)');
});

it('yönetim: görüşme şekli, şehirler ve plan kaydedilir; yüz yüzede şehir zorunlu', function () {
    $admin = User::factory()->create()->assignRole('yonetici');
    $base = ['title' => 'Sistem', 'sessions_count' => 2, 'duration_minutes' => 60, 'price' => '1.000', 'validity_days' => 60, 'is_active' => 1];

    $this->actingAs($admin)->post('/yonetim/danismanlik/paketler', $base + ['delivery' => 'both', 'locations' => ''])->assertSessionHasErrors('locations');

    $this->post('/yonetim/danismanlik/paketler', $base + ['delivery' => 'both', 'locations' => 'Kıbrıs, İzmir ,', 'session_plan' => "Çakra analizi\n\nHipnoz"])->assertSessionHasNoErrors();
    $p = ConsultingPackage::where('slug', 'sistem')->first();
    expect($p->locations)->toBe(['Kıbrıs', 'İzmir'])->and($p->session_plan)->toBe(['Çakra analizi', 'Hipnoz']);

    $this->get('/danismanlik')->assertOk()->assertSee('Online veya yüz yüze · Kıbrıs, İzmir')->assertSee('2. görüşme');
});

it('şifa ve enerji paketleri ayrı sayfada; danışmanlık sayfasında görünmez; yönetimden kategori seçilir', function () {
    ConsultingPackage::factory()->create(['title' => 'Prana Enerji Seansı', 'category' => 'sifa', 'is_active' => true]);
    ConsultingPackage::factory()->create(['title' => 'Bireysel Danışmanlık', 'category' => 'danismanlik', 'is_active' => true]);

    $this->get('/sifa-ve-enerji')->assertOk()->assertSee('Şifa ve Enerji Çalışmaları')->assertSee('Prana Enerji Seansı')->assertDontSee('Bireysel Danışmanlık');
    $this->get('/danismanlik')->assertOk()->assertSee('Bireysel Danışmanlık')->assertDontSee('Prana Enerji Seansı');
    $this->get('/')->assertSee('href="'.url('/sifa-ve-enerji').'"', false);

    $admin = User::factory()->create()->assignRole('yonetici');
    $this->actingAs($admin)->post('/yonetim/danismanlik/paketler', ['title' => 'Mekan Temizliği', 'category' => 'sifa', 'delivery' => 'online', 'sessions_count' => 1, 'duration_minutes' => 60, 'price' => '2.000', 'validity_days' => 90, 'is_active' => 1])->assertSessionHasNoErrors();
    expect(ConsultingPackage::where('slug', 'mekan-temizligi')->first()->category)->toBe(App\Enums\ConsultingCategory::Healing);

    app(App\Support\Settings::class)->set('features.appointments', false);
    $this->get('/sifa-ve-enerji')->assertNotFound();
});

it('alt başlıklı paketler danışmanlık sayfasında kendi başlığı altında, sonda listelenir; yönetimden alt başlık girilir', function () {
    ConsultingPackage::factory()->create(['title' => 'Yoga Seansı', 'category' => 'danismanlik', 'subgroup' => 'Fitness Danışmanlık', 'is_active' => true, 'sort_order' => 1]);
    ConsultingPackage::factory()->create(['title' => 'Bireysel Danışmanlık', 'category' => 'danismanlik', 'is_active' => true, 'sort_order' => 50]);

    $this->get('/danismanlik')->assertOk()
        ->assertSee('id="fitness-danismanlik"', false)
        ->assertSeeInOrder(['Bireysel Danışmanlık', 'Fitness Danışmanlık</h2>', 'Yoga Seansı'], false);

    $admin = User::factory()->create()->assignRole('yonetici');
    $this->actingAs($admin)->post('/yonetim/danismanlik/paketler', ['title' => 'Fitness Seans', 'category' => 'danismanlik', 'subgroup' => ' Fitness Danışmanlık ', 'delivery' => 'online', 'sessions_count' => 1, 'duration_minutes' => 60, 'price' => '1.000', 'validity_days' => 90, 'is_active' => 1])->assertSessionHasNoErrors();
    expect(ConsultingPackage::where('slug', 'fitness-seans')->first()->subgroup)->toBe('Fitness Danışmanlık');
});

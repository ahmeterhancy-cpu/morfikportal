<?php

use App\Actions\Booking\BookAppointment;
use App\Actions\Booking\CreateManualAppointment;
use App\Actions\Booking\RescheduleAppointment;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AvailabilityRule;
use App\Models\ConsultingCredit;
use App\Models\ConsultingPackage;
use App\Models\User;
use App\Notifications\Transactional;
use App\Services\Booking\AvailabilityService;
use App\Support\Settings;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/* Danışmanlık & randevu: rsanal karşılaştırmasıyla eklenenler (ara süre, kural aç/kapa, ileri tarih sınırı,
   erteleme, elle randevu, takvim, bağlantı, CSV, .ics, randevu kuralları). */

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->travelTo(Carbon::parse('2030-01-07 08:00')); // Pazartesi
    Notification::fake();
    $this->teacher = User::factory()->create()->assignRole('egitmen');
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->student = User::factory()->create(['name' => 'Ayşe Yılmaz'])->assignRole('ogrenci');
    $this->package = ConsultingPackage::factory()->create(['sessions_count' => 3, 'duration_minutes' => 60]);
    $this->credit = ConsultingCredit::create(['user_id' => $this->student->id, 'consulting_package_id' => $this->package->id, 'total' => 3, 'remaining' => 3, 'expires_at' => now()->addDays(90)]);
    $this->rule = AvailabilityRule::create(['instructor_id' => $this->teacher->id, 'weekday' => 2, 'start_time' => '10:00', 'end_time' => '13:00', 'slot_minutes' => 60]); // Salı
    $this->tuesday = fn (int $h, int $m = 0) => Carbon::parse('2030-01-08')->setTime($h, $m);
    $this->slotsOn = fn (string $date, int $minutes = 60, ?int $ignore = null) => collect((new AvailabilityService)->slots($this->teacher, Carbon::parse($date), $minutes, $ignore))->map->format('H:i')->all();
});

it('ara süre dolu randevunun komşu saatini kapatır; kapalı kural saat üretmez', function () {
    $this->rule->update(['buffer_minutes' => 30]);
    app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(10));

    expect(($this->slotsOn)('2030-01-08'))->toBe(['12:00']); // 11:00, 10:00 bitişi + 30 dk aranın içinde

    $this->rule->update(['is_active' => false]);
    expect(($this->slotsOn)('2030-01-08'))->toBe([]);
});

it('en ileri tarih sınırı aşılan günlerde saat çıkmaz', function () {
    expect(($this->slotsOn)('2030-01-15'))->not->toBe([]); // 8 gün sonra, varsayılan 30
    app(Settings::class)->set('appointments.max_days_ahead', 5);

    expect(($this->slotsOn)('2030-01-15'))->toBe([])
        ->and(array_keys((new AvailabilityService)->bookableDays($this->teacher, 60)))->toBe(['2030-01-08']);
});

it('öğrenci ertelemesi: kendi saati boş sayılır, hak bir kez, süre sınırı, kapalı ayar ve dolu saat', function () {
    $a = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(10));
    $a->update(['reminded_at' => now()]);
    $reschedule = app(RescheduleAppointment::class);

    // 10:00–11:00 randevusu 11:00'a taşınabilir (kendi aralığı yok sayılır)
    $reschedule->handle($a, ($this->tuesday)(11));
    $a->refresh();
    expect($a->starts_at->format('H:i'))->toBe('11:00')->and($a->ends_at->format('H:i'))->toBe('12:00')
        ->and($a->reschedule_count)->toBe(1)->and($a->reminded_at)->toBeNull()->and($this->credit->fresh()->remaining)->toBe(2);
    Notification::assertSentTo($this->student, Transactional::class, fn ($n) => $n->template === 'appointment_rescheduled');

    // ikinci erteleme: hak bitti
    expect(fn () => $reschedule->handle($a->fresh(), ($this->tuesday)(12)))->toThrow(InvalidArgumentException::class, 'erteleme hakkınızı');

    // yönetim ertelemesi hakkı tüketmez, kural dışı saat serbest
    $reschedule->handle($a->fresh(), Carbon::parse('2030-01-09 16:00'), byStudent: false);
    expect($a->fresh()->reschedule_count)->toBe(1)->and($a->fresh()->starts_at->format('Y-m-d H:i'))->toBe('2030-01-09 16:00');

    // erteleme kapalı
    $b = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(10));
    app(Settings::class)->set('appointments.student_reschedule_limit', 0);
    expect(fn () => $reschedule->handle($b, ($this->tuesday)(12)))->toThrow(InvalidArgumentException::class, 'kapalı');
    app(Settings::class)->set('appointments.student_reschedule_limit', 2);

    // başkasının dolu saati
    $other = User::factory()->create()->assignRole('ogrenci');
    $otherCredit = ConsultingCredit::create(['user_id' => $other->id, 'consulting_package_id' => $this->package->id, 'total' => 1, 'remaining' => 1, 'expires_at' => now()->addDays(30)]);
    app(BookAppointment::class)->handle($other, $otherCredit, $this->teacher, ($this->tuesday)(12));
    expect(fn () => $reschedule->handle($b->fresh(), ($this->tuesday)(12)))->toThrow(InvalidArgumentException::class, 'müsait değil');

    // iptal süresi geçince ertelenemez
    $this->travelTo(Carbon::parse('2030-01-07 12:00')); // randevuya 22 saat
    expect(fn () => $reschedule->handle($b->fresh(), ($this->tuesday)(11)))->toThrow(InvalidArgumentException::class, 'saatten az');
});

it('panel: ertele kipi, yeni saate taşıma, takvim dosyası; başkasının randevusu kapalı', function () {
    $a = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(10));
    $this->actingAs($this->student);

    $this->get('/panel/randevularim')->assertOk()->assertSee('Ertele')->assertSee('Takvime ekle');
    $this->get('/panel/randevularim?ertele='.$a->id)->assertOk()->assertSee('Randevuyu ertele')->assertSee('Yeni saati onayla')->assertSee('11:00');

    $this->post('/panel/randevularim/'.$a->id.'/ertele', ['start' => '2030-01-08 12:00'])->assertRedirect('/panel/randevularim')->assertSessionHas('status');
    expect($a->fresh()->starts_at->format('H:i'))->toBe('12:00');
    $this->post('/panel/randevularim/'.$a->id.'/ertele', ['start' => '2030-01-08 11:00'])->assertSessionHas('booking_error');

    $ics = $this->get('/panel/randevularim/'.$a->id.'/takvim.ics')->assertOk();
    expect($ics->headers->get('Content-Type'))->toContain('text/calendar')
        ->and($ics->getContent())->toContain('BEGIN:VEVENT')->toContain('DTSTART:20300108T100000Z'); // 12:00 Famagusta = 10:00 UTC

    $intruder = User::factory()->create()->assignRole('ogrenci');
    $this->actingAs($intruder)->get('/panel/randevularim/'.$a->id.'/takvim.ics')->assertNotFound();
    $this->actingAs($intruder)->post('/panel/randevularim/'.$a->id.'/ertele', ['start' => '2030-01-08 11:00'])->assertForbidden();
});

it('elle randevu: kural dışı saat, hak düşümü, haksız kayıt, çakışma; eğitmen yalnız kendine açar', function () {
    $create = app(CreateManualAppointment::class);
    $a = $create->handle($this->student, $this->teacher, Carbon::parse('2030-01-09 15:00'), 45, $this->admin, $this->credit->id);
    expect($a->ends_at->format('H:i'))->toBe('15:45')->and($a->created_by)->toBe($this->admin->id)->and($this->credit->fresh()->remaining)->toBe(2);
    Notification::assertSentTo($this->student, Transactional::class, fn ($n) => $n->template === 'appointment_booked');

    expect(fn () => $create->handle($this->student, $this->teacher, Carbon::parse('2030-01-09 15:30'), 60, $this->admin))->toThrow(InvalidArgumentException::class, 'başka bir randevusu');

    $free = $create->handle($this->student, $this->teacher, Carbon::parse('2030-01-09 17:00'), 60, $this->admin, null, ['mode' => 'in_person', 'location' => 'Kıbrıs']);
    expect($free->consulting_credit_id)->toBeNull()->and($free->mode)->toBe('in_person')->and($free->meeting_url)->toBeNull()->and($this->credit->fresh()->remaining)->toBe(2);

    // HTTP: eğitmen başka eğitmen adına açamaz (kendisine yazılır)
    $other = User::factory()->create()->assignRole('egitmen');
    $this->actingAs($this->teacher)->post('/yonetim/danismanlik/randevular', [
        'user_id' => $this->student->id, 'instructor_id' => $other->id, 'date' => '2030-01-10', 'time' => '09:00', 'minutes' => 60, 'mode' => 'online',
        'meeting_url' => 'https://meet.example.com/x',
    ])->assertRedirect()->assertSessionHas('status');
    $made = Appointment::latest('id')->first();
    expect($made->instructor_id)->toBe($this->teacher->id)->and($made->meeting_url)->toBe('https://meet.example.com/x');

    $this->actingAs(User::factory()->create()->assignRole('asistan'))->post('/yonetim/danismanlik/randevular', ['user_id' => $this->student->id])->assertForbidden();
});

it('yönetim ertelemesi, bağlantı oluşturma ve iptal bildirimi; asistan değiştiremez', function () {
    $a = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(10));
    $this->actingAs($this->admin);

    $this->post('/yonetim/danismanlik/randevular/'.$a->id.'/ertele', ['date' => '2030-01-12', 'time' => '18:30', 'minutes' => 90])->assertRedirect()->assertSessionHas('status');
    expect($a->fresh()->starts_at->format('Y-m-d H:i'))->toBe('2030-01-12 18:30')->and($a->fresh()->ends_at->format('H:i'))->toBe('20:00');

    $this->post('/yonetim/danismanlik/randevular/'.$a->id.'/baglanti', ['meeting_url' => 'https://meet.example.com/oda-1'])->assertSessionHas('status');
    expect($a->fresh()->meeting_url)->toBe('https://meet.example.com/oda-1');
    Notification::assertSentTo($this->student, Transactional::class, fn ($n) => $n->template === 'appointment_link');

    // otomatik: MeetingProvider (Zoom yok → ayardaki varsayılan bağlantı)
    app(Settings::class)->set('appointments.default_meeting_url', 'https://meet.example.com/varsayilan');
    $this->post('/yonetim/danismanlik/randevular/'.$a->id.'/baglanti', ['meeting_url' => ''])->assertSessionHas('status');
    expect($a->fresh()->meeting_url)->toBe('https://meet.example.com/varsayilan')->and($a->fresh()->meeting_provider)->toBe('manual');

    $assistant = User::factory()->create()->assignRole('asistan');
    $this->actingAs($assistant)->get('/yonetim/danismanlik/takvim?tarih=2030-01-12')->assertOk()->assertSee('Ayşe Yılmaz');
    $this->actingAs($assistant)->post('/yonetim/danismanlik/randevular/'.$a->id.'/ertele', ['date' => '2030-01-13', 'time' => '10:00'])->assertForbidden();
    $this->actingAs(User::factory()->create()->assignRole('egitmen'))->post('/yonetim/danismanlik/randevular/'.$a->id.'/baglanti', ['meeting_url' => 'https://x.test'])->assertForbidden();

    $this->actingAs($this->admin)->post('/yonetim/danismanlik/randevular/'.$a->id.'/iptal', ['iade' => '1'])->assertSessionHas('status');
    expect($a->fresh()->status)->toBe(AppointmentStatus::Cancelled)->and($a->fresh()->cancelled_by)->toBe($this->admin->id)->and($a->fresh()->cancelled_at)->not->toBeNull();
    Notification::assertSentTo($this->student, Transactional::class, fn ($n) => $n->template === 'appointment_cancelled');
});

it('öğrenci kendi iptalinde bildirim almaz', function () {
    $a = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(10));
    $this->actingAs($this->student)->post('/panel/randevularim/'.$a->id.'/iptal')->assertSessionHas('status');
    Notification::assertNotSentTo($this->student, Transactional::class, fn ($n) => $n->template === 'appointment_cancelled');
});

it('takvim: haftalık ve günlük görünüm, boş/dolu hücreler; eğitmen yalnız kendini görür', function () {
    app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(11));
    $other = User::factory()->create()->assignRole('egitmen');
    $otherStudent = User::factory()->create(['name' => 'Başka Öğrenci']);
    Appointment::create(['user_id' => $otherStudent->id, 'instructor_id' => $other->id, 'starts_at' => ($this->tuesday)(15), 'ends_at' => ($this->tuesday)(16), 'status' => 'scheduled']);

    $week = $this->actingAs($this->admin)->get('/yonetim/danismanlik/takvim?tarih=2030-01-08&egitmen='.$this->teacher->id)->assertOk();
    $week->assertSee('Ayşe Yılmaz')->assertSee('10:00')->assertSee('Boş')->assertDontSee('Başka Öğrenci');
    $this->get('/yonetim/danismanlik/takvim?tarih=2030-01-08')->assertOk()->assertSee('Başka Öğrenci')->assertSee('Ayşe Yılmaz');
    $this->get('/yonetim/danismanlik/takvim?tarih=2030-01-08&gorunum=gun&egitmen='.$this->teacher->id)->assertOk()->assertSee('Ayşe Yılmaz');
    $a = Appointment::where('user_id', $this->student->id)->first();
    $this->get('/yonetim/danismanlik/takvim?tarih=2030-01-08&randevu='.$a->id)->assertOk()->assertSee('Taşı')->assertSee('Otomatik oluştur');

    $this->actingAs($this->teacher)->get('/yonetim/danismanlik/takvim?tarih=2030-01-08')->assertOk()->assertSee('Ayşe Yılmaz')->assertDontSee('Başka Öğrenci');
    $this->actingAs($this->student)->get('/yonetim/danismanlik/takvim')->assertForbidden();
});

it('liste süzgeçleri, istatistik ve CSV dışa aktarma', function () {
    app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(10));
    $this->actingAs($this->admin);

    $this->get('/yonetim/danismanlik?q=Ayşe')->assertOk()->assertSee('Ayşe Yılmaz')->assertSee('Gelmeme (90 gün)');
    $this->get('/yonetim/danismanlik?q=Yok')->assertOk()->assertDontSee('Ayşe Yılmaz');
    $this->get('/yonetim/danismanlik?donem=gecmis')->assertOk()->assertDontSee('Ayşe Yılmaz');

    $csv = $this->get('/yonetim/danismanlik/disa-aktar?donem=tumu')->assertOk();
    expect($csv->streamedContent())->toContain('Ayşe Yılmaz')->toContain('08.01.2030');
});

it('öğrenci arama kullanılabilir hakları döner', function () {
    $this->actingAs($this->admin)->getJson('/yonetim/danismanlik/ogrenci-ara?q=Ayşe')->assertOk()
        ->assertJsonPath('0.name', 'Ayşe Yılmaz')->assertJsonPath('0.credits.0.id', $this->credit->id)->assertJsonPath('0.credits.0.minutes', 60);
    $this->getJson('/yonetim/danismanlik/ogrenci-ara?q=A')->assertOk()->assertExactJson([]);
});

it('müsaitlik: kural güncelleme, günlere kopyalama, randevu kuralları yalnız yönetici', function () {
    $this->actingAs($this->teacher);
    $this->put('/yonetim/danismanlik/musaitlik/'.$this->rule->id, ['weekday' => 2, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 45, 'buffer_minutes' => 15, 'is_active' => '1'])->assertSessionHasNoErrors();
    expect($this->rule->fresh()->only(['slot_minutes', 'buffer_minutes', 'is_active']))->toBe(['slot_minutes' => 45, 'buffer_minutes' => 15, 'is_active' => true]);

    $this->post('/yonetim/danismanlik/musaitlik/kopyala', ['from' => 2, 'to' => [3, 4, 2]])->assertSessionHas('status');
    expect(AvailabilityRule::where('instructor_id', $this->teacher->id)->pluck('weekday')->sort()->values()->all())->toBe([2, 3, 4]);

    $foreign = AvailabilityRule::create(['instructor_id' => User::factory()->create()->assignRole('egitmen')->id, 'weekday' => 1, 'start_time' => '10:00', 'end_time' => '11:00', 'slot_minutes' => 60]);
    $this->put('/yonetim/danismanlik/musaitlik/'.$foreign->id, ['weekday' => 1, 'start_time' => '10:00', 'end_time' => '11:00', 'slot_minutes' => 60])->assertForbidden();

    $this->put('/yonetim/danismanlik/randevu-kurallari', ['min_lead_hours' => 2, 'max_days_ahead' => 60, 'cancel_hours' => 12, 'student_reschedule_limit' => 2, 'reminder_hours' => 3])->assertForbidden();
    $this->actingAs($this->admin)->put('/yonetim/danismanlik/randevu-kurallari', ['min_lead_hours' => 2, 'max_days_ahead' => 60, 'cancel_hours' => 12, 'student_reschedule_limit' => 2, 'reminder_hours' => 3])->assertSessionHas('status');
    expect((int) setting('appointments.max_days_ahead'))->toBe(60)->and((int) setting('appointments.student_reschedule_limit'))->toBe(2);
    $this->get('/yonetim/danismanlik/musaitlik?egitmen='.$this->teacher->id)->assertOk()->assertSee('Randevu kuralları')->assertSee('Öğrencinin göreceği saatler');
});

it('yönetim takvimi (genel) randevuyu danışmanlık takvimine bağlar', function () {
    $a = app(BookAppointment::class)->handle($this->student, $this->credit, $this->teacher, ($this->tuesday)(10));
    $items = app(App\Services\Calendar\CalendarFeed::class)->admin($this->admin, Carbon::parse('2030-01-01'), Carbon::parse('2030-01-31'));
    expect($items->firstWhere('kind', 'appointment')['url'] ?? null)->toContain('/yonetim/danismanlik/takvim?tarih=2030-01-08&randevu='.$a->id);
});

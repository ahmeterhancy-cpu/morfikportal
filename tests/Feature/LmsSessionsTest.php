<?php

use App\Models\Attendance;
use App\Models\CalendarEvent;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Lesson;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\Transactional;
use App\Services\Calendar\CalendarFeed;
use App\Services\Messaging\Notifier;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2027-03-10 09:00'));
    $this->seed(ProductionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->teacher = User::factory()->create()->assignRole('egitmen');
    $this->assistant = User::factory()->create()->assignRole('asistan');
    $this->event = Course::factory()->inPerson()->create(['title' => 'Üç Günlük Kamp', 'instructor_id' => $this->teacher->id]);
});

function lmsTicket(CourseSession $session, ?User $user = null): Ticket
{
    return Ticket::create(['user_id' => ($user ?? User::factory()->create())->id, 'course_session_id' => $session->id, 'code' => strtoupper(Str::random(10))]);
}

/** 3 günlük oturum: 9, 10, 11 Mart 2027 (10 Mart = bugün). */
function threeDaySession(Course $course, array $attrs = []): CourseSession
{
    test()->actingAs(test()->admin)->post("/yonetim/etkinlikler/{$course->id}/oturumlar", array_merge([
        'days' => [
            ['date' => '2027-03-09', 'start' => '10:00', 'end' => '17:00', 'label' => ''],
            ['date' => '2027-03-10', 'start' => '10:00', 'end' => '17:00', 'label' => 'Uygulama günü'],
            ['date' => '2027-03-11', 'start' => '09:30', 'end' => '13:00', 'label' => ''],
        ],
        'capacity' => 10, 'waitlist_enabled' => '1',
    ], $attrs))->assertSessionHasNoErrors();

    return $course->sessions()->latest('id')->first()->load('days');
}

it('çok günlü oturum: günler kaydedilir, oturum aralığı günlerden hesaplanır; eski tek gün biçimi de çalışır', function () {
    $session = threeDaySession($this->event);

    expect($session->days)->toHaveCount(3)
        ->and($session->starts_at->format('Y-m-d H:i'))->toBe('2027-03-09 10:00')
        ->and($session->ends_at->format('Y-m-d H:i'))->toBe('2027-03-11 13:00')
        ->and($session->days[1]->label)->toBe('Uygulama günü')
        ->and($session->isMultiDay())->toBeTrue();

    // Düzenle: bir gün kaldır, birinin saatini değiştir (kimlik korunur)
    $d = $session->days;
    $this->put('/yonetim/oturumlar/'.$session->id, ['days' => [
        ['id' => $d[0]->id, 'date' => '2027-03-09', 'start' => '11:00', 'end' => '17:00'],
        ['id' => $d[1]->id, 'date' => '2027-03-10', 'start' => '10:00', 'end' => '17:00'],
    ]])->assertSessionHasNoErrors();
    $session->refresh()->load('days');
    expect($session->days)->toHaveCount(2)->and($session->days[0]->id)->toBe($d[0]->id)
        ->and($session->starts_at->format('H:i'))->toBe('11:00')->and($session->ends_at->format('Y-m-d'))->toBe('2027-03-10');

    // Bitiş saati başlangıçtan önce olamaz
    $this->post("/yonetim/etkinlikler/{$this->event->id}/oturumlar", ['days' => [['date' => '2027-04-01', 'start' => '12:00', 'end' => '10:00']]])->assertSessionHasErrors('days.0.end');

    // Eski biçim (starts_at/ends_at) ve fabrika ile oluşturulan oturum tek gün olur
    $this->post("/yonetim/etkinlikler/{$this->event->id}/oturumlar", ['starts_at' => '2027-05-01 10:00', 'ends_at' => '2027-05-01 17:00'])->assertSessionHasNoErrors();
    expect($this->event->sessions()->latest('id')->first()->days()->count())->toBe(1);
    $single = CourseSession::factory()->create(['course_id' => $this->event->id]);
    expect($single->days()->count())->toBe(1);
    $single->update(['starts_at' => '2027-06-01 09:00', 'ends_at' => '2027-06-01 12:00']);
    expect($single->days()->first()->starts_at->format('Y-m-d H:i'))->toBe('2027-06-01 09:00');
});

it('yoklaması alınmış gün silinemez', function () {
    $session = threeDaySession($this->event);
    $ticket = lmsTicket($session);
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$session->days[0]->id)->assertSessionHas('status');

    $this->put('/yonetim/oturumlar/'.$session->id, ['days' => [
        ['id' => $session->days[1]->id, 'date' => '2027-03-10', 'start' => '10:00', 'end' => '17:00'],
    ]])->assertSessionHasErrors('days');
    expect($session->days()->count())->toBe(3);
});

it('gün bazlı yoklama: QR sayfası bugünün gününe giriş yaptırır, çift giriş tek kayıt, gün seçilebilir, geri alınır', function () {
    $session = threeDaySession($this->event);
    $ticket = lmsTicket($session);
    [$d1, $d2, $d3] = $session->days->all();
    $this->actingAs($this->assistant);

    $this->get('/yonetim/bilet/'.strtolower($ticket->code))->assertOk()->assertSee('Giriş yap · Uygulama günü')->assertSee('1. gün');
    $this->post('/yonetim/bilet/'.$ticket->code.'/giris')->assertRedirect('/yonetim/bilet/'.$ticket->code); // varsayılan: bugün (d2)
    $this->post('/yonetim/bilet/'.$ticket->code.'/giris'); // çift okutma
    expect(Attendance::where('ticket_id', $ticket->id)->pluck('event_session_day_id')->all())->toBe([$d2->id])
        ->and($ticket->fresh()->status->value)->toBe('used');
    $this->get('/yonetim/bilet/'.$ticket->code)->assertSee('Giriş zaten yapıldı')->assertSee('1/3 gün katıldı');

    // Başka gün seçilerek giriş
    $this->post('/yonetim/bilet/'.$ticket->code.'/giris?gun='.$d1->id);
    expect($ticket->attendances()->count())->toBe(2);

    // Başka oturumun günü reddedilir
    $other = CourseSession::factory()->create(['course_id' => $this->event->id]);
    $this->post('/yonetim/bilet/'.$ticket->code.'/giris?gun='.$other->days()->first()->id)->assertStatus(422);

    // Geri al: yalnız seçilen gün; hepsi geri alınınca bilet yeniden geçerli
    $this->delete('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$d1->id);
    expect($ticket->attendances()->pluck('event_session_day_id')->all())->toBe([$d2->id])->and($ticket->fresh()->status->value)->toBe('used');
    $this->delete('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$d2->id);
    expect($ticket->attendances()->count())->toBe(0)->and($ticket->fresh()->status->value)->toBe('valid');

    // Bugün oturum günü değilse gün seçmek gerekir
    $this->travelTo(Carbon::parse('2027-03-12 09:00'));
    $this->post('/yonetim/bilet/'.$ticket->code.'/giris')->assertStatus(422);
    $this->get('/yonetim/bilet/'.$ticket->code)->assertOk()->assertSee('Bugün bu oturumun günü değil');

    // İptal bilet girmez
    $ticket->update(['status' => 'cancelled']);
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$d3->id)->assertStatus(422);
});

it('yoklama ekranı: gün seçimi, sayılar, arama alanı; işaretle/kaldır (JSON) ve gün bazlı CSV', function () {
    $session = threeDaySession($this->event);
    $a = lmsTicket($session, User::factory()->create(['name' => 'Ayşe Yılmaz']));
    $b = lmsTicket($session, User::factory()->create(['name' => 'Mehmet Kaya']));
    $cancelled = lmsTicket($session, User::factory()->create(['name' => 'İptal Kişi']));
    $cancelled->update(['status' => 'cancelled']);
    $d2 = $session->days[1];

    $this->actingAs($this->assistant)->get('/yonetim/oturumlar/'.$session->id.'/yoklama')->assertOk()
        ->assertSee('Ayşe Yılmaz')->assertSee('Mehmet Kaya')->assertDontSee('İptal Kişi')
        ->assertSee('Uygulama günü · Bugün')->assertSee('Ad, e-posta veya bilet kodu ara');

    $this->postJson('/yonetim/oturumlar/'.$session->id.'/yoklama', ['ticket_id' => $a->id, 'gun' => $d2->id])->assertOk()->assertJson(['present' => true, 'count' => 1]);
    $this->postJson('/yonetim/oturumlar/'.$session->id.'/yoklama', ['ticket_id' => $b->id, 'gun' => $d2->id])->assertJson(['present' => true, 'count' => 2]);
    $this->postJson('/yonetim/oturumlar/'.$session->id.'/yoklama', ['ticket_id' => $b->id, 'gun' => $d2->id])->assertJson(['present' => false, 'count' => 1]);
    $this->post('/yonetim/oturumlar/'.$session->id.'/yoklama', ['ticket_id' => $cancelled->id, 'gun' => $d2->id])->assertStatus(422);
    $this->post('/yonetim/oturumlar/'.$session->id.'/yoklama', ['ticket_id' => $b->id, 'gun' => $d2->id])
        ->assertRedirect(route('admin.sessions.attendance', [$session, 'gun' => $d2->id]));

    $this->get('/yonetim/oturumlar/'.$session->id.'/yoklama?gun='.$d2->id)->assertSee('2')->assertSee('%100');

    $csv = $this->get('/yonetim/oturumlar/'.$session->id.'/yoklama.csv')->assertOk()->streamedContent();
    expect($csv)->toContain('Uygulama günü (10.03.2027)')->toContain('Katıldığı gün')->toContain('Ayşe Yılmaz')->toContain('1/3');

    // Başka eğitmenin etkinliğinde eğitmen yoklama alamaz
    $foreign = CourseSession::factory()->create();
    $this->actingAs($this->teacher)->get('/yonetim/oturumlar/'.$foreign->id.'/yoklama')->assertForbidden();
    $this->get('/yonetim/oturumlar/'.$session->id.'/yoklama')->assertOk();
});

it('sertifika eşiği: tek günlük oturumda girişte verilir; çok günlüde gerekli gün sayısına ulaşınca, tek kez', function () {
    // Tek gün: eski davranış
    $single = CourseSession::factory()->create(['course_id' => $this->event->id, 'starts_at' => '2027-03-10 10:00', 'ends_at' => '2027-03-10 17:00']);
    $t = lmsTicket($single);
    $this->actingAs($this->admin)->post('/yonetim/biletler/'.$t->id.'/giris');
    expect(Certificate::where('user_id', $t->user_id)->where('course_id', $this->event->id)->count())->toBe(1);

    // Çok gün, eşik boş = tüm günler (3)
    $other = Course::factory()->inPerson()->create();
    $session = threeDaySession($other);
    $ticket = lmsTicket($session);
    $days = $session->days;
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$days[0]->id);
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$days[1]->id);
    expect(Certificate::where('user_id', $ticket->user_id)->count())->toBe(0);
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$days[2]->id);
    expect(Certificate::where('user_id', $ticket->user_id)->count())->toBe(1);
    $this->delete('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$days[2]->id);
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris?gun='.$days[2]->id); // idempotent
    expect(Certificate::where('user_id', $ticket->user_id)->count())->toBe(1);

    // Eşik 2 gün
    $third = Course::factory()->inPerson()->create();
    $s2 = threeDaySession($third, ['min_attendance_days' => 2]);
    expect($s2->min_attendance_days)->toBe(2)->and($s2->requiredAttendanceDays())->toBe(2);
    $t2 = lmsTicket($s2);
    $this->post('/yonetim/biletler/'.$t2->id.'/giris?gun='.$s2->days[0]->id);
    expect(Certificate::where('user_id', $t2->user_id)->count())->toBe(0);
    $this->post('/yonetim/biletler/'.$t2->id.'/giris?gun='.$s2->days[2]->id);
    expect(Certificate::where('user_id', $t2->user_id)->where('course_id', $third->id)->count())->toBe(1);

    // Eşik gün sayısından büyükse tüm günler
    $s2->update(['min_attendance_days' => 9]);
    expect($s2->fresh()->load('days')->requiredAttendanceDays())->toBe(3);
});

it('site ve panel: etkinlik sayfası, Biletlerim ve .ics tüm günleri gösterir; hatırlatma tüm günleri yazar', function () {
    $session = threeDaySession($this->event);
    $student = User::factory()->create()->assignRole('ogrenci');
    $ticket = lmsTicket($session, $student);
    $this->event->update(['status' => 'published', 'published_at' => '2027-01-01 00:00']);

    $this->travelTo(Carbon::parse('2027-03-01 09:00'));
    $this->get('/etkinlikler/'.$this->event->slug)->assertOk()->assertSee('3 gün')->assertSee('Uygulama günü')->assertSee('1. gün');
    $this->get('/etkinlikler')->assertOk()->assertSee('3 gün')->assertSee('/etkinlikler/takvim', false);

    $this->actingAs($student)->get('/panel/biletlerim')->assertOk()->assertSee('Uygulama günü')->assertSee('3. gün');
    $ics = $this->get('/panel/biletlerim/'.$ticket->id.'/takvim.ics')->assertOk()->getContent();
    expect(substr_count($ics, 'BEGIN:VEVENT'))->toBe(3)->and($ics)->toContain('(2/3. gün)')->toContain('DTSTART:20270311T');

    Notification::fake();
    app(Notifier::class)->eventReminder($ticket);
    Notification::assertSentTo($student, Transactional::class, fn ($n) => collect($n->lines)->contains(fn ($l) => str_contains($l, 'Günler:') && str_contains($l, 'Uygulama günü')));
});

it('tüm oturumlar sayfası: süzgeçler, doluluk ve oran; eğitmen yalnız kendi etkinliklerini görür; öğrenci giremez', function () {
    $session = threeDaySession($this->event);
    $t = lmsTicket($session);
    $this->post('/yonetim/biletler/'.$t->id.'/giris?gun='.$session->days[0]->id);
    $otherTeacher = User::factory()->create()->assignRole('egitmen');
    $foreignCourse = Course::factory()->inPerson()->create(['title' => 'Başka Eğitmenin Atölyesi', 'instructor_id' => $otherTeacher->id]);
    $future = CourseSession::factory()->create(['course_id' => $foreignCourse->id, 'starts_at' => '2027-04-01 10:00', 'ends_at' => '2027-04-01 17:00']);
    $past = CourseSession::factory()->create(['course_id' => $foreignCourse->id, 'starts_at' => '2027-01-05 10:00', 'ends_at' => '2027-01-05 17:00']);
    $cancelled = CourseSession::factory()->create(['course_id' => $this->event->id, 'starts_at' => '2027-05-01 10:00', 'ends_at' => '2027-05-01 17:00', 'status' => 'cancelled']);
    $row = fn (CourseSession $s) => '/yonetim/oturumlar/'.$s->id.'/yoklama"'; // satırdaki yoklama bağlantısı (süzgeç seçeneklerinden bağımsız)

    $this->actingAs($this->admin)->get('/yonetim/oturumlar')->assertOk()
        ->assertSee($row($session), false)->assertSee($row($future), false)->assertDontSee($row($past), false)->assertDontSee($row($cancelled), false)
        ->assertSee('1 / 10')->assertSee('%100'); // 1 giriş / (1 bilet × 1 başlamış gün; 2. gün 10:00'da başlar)
    $this->get('/yonetim/oturumlar?durum=bugun')->assertOk()->assertSee($row($session), false)->assertDontSee($row($future), false);
    $this->get('/yonetim/oturumlar?durum=gecmis')->assertOk()->assertSee($row($past), false)->assertDontSee($row($session), false);
    $this->get('/yonetim/oturumlar?durum=iptal')->assertOk()->assertSee($row($cancelled), false)->assertDontSee($row($session), false);
    $this->get('/yonetim/oturumlar?durum=tumu&egitmen='.$otherTeacher->id)->assertOk()->assertSee($row($past), false)->assertDontSee($row($session), false);
    $this->get('/yonetim/oturumlar?durum=tumu&etkinlik='.$this->event->id)->assertOk()->assertSee($row($cancelled), false)->assertDontSee($row($future), false);

    $this->actingAs($this->teacher)->get('/yonetim/oturumlar?durum=tumu')->assertOk()->assertSee($row($session), false)->assertDontSee($row($future), false)->assertDontSee('Başka Eğitmenin Atölyesi');
    $this->actingAs($this->assistant)->get('/yonetim/oturumlar')->assertOk()->assertSee($row($future), false);
    $this->actingAs(User::factory()->create()->assignRole('ogrenci'))->get('/yonetim/oturumlar')->assertForbidden();
});

it('yönetim takvimi: oturum günleri, canlı dersler, randevular ve elle kayıtlar; kayıt ekle/düzenle/sil; eğitmen ekleyemez', function () {
    $session = threeDaySession($this->event);
    $online = Course::factory()->create(['instructor_id' => $this->teacher->id]);
    Lesson::create(['course_id' => $online->id, 'title' => 'Canlı Soru Cevap', 'type' => 'live', 'live_starts_at' => '2027-03-15 20:00']);

    $this->actingAs($this->admin)->get('/yonetim/takvim?ay=2027-03')->assertOk()
        ->assertSee('Mart 2027')->assertSee('Üç Günlük Kamp')->assertSee('Canlı Soru Cevap')->assertSee('Uygulama günü');

    $this->post('/yonetim/takvim', ['title' => 'Ekip toplantısı', 'type' => 'meeting', 'starts_at' => '2027-03-20 14:00', 'ends_at' => '2027-03-21 15:00'])->assertRedirect('/yonetim/takvim?ay=2027-03');
    $entry = CalendarEvent::firstOrFail();
    $this->get('/yonetim/takvim?ay=2027-03')->assertSee('Ekip toplantısı');
    $this->get('/yonetim/takvim?ay=2027-03&duzenle='.$entry->id)->assertOk()->assertSee('Kaydı düzenle');
    $this->put('/yonetim/takvim/'.$entry->id, ['title' => 'Ekip toplantısı (ertelendi)', 'type' => 'deadline', 'starts_at' => '2027-04-02 10:00'])->assertSessionHasNoErrors();
    expect($entry->fresh()->title)->toBe('Ekip toplantısı (ertelendi)')->and($entry->fresh()->type->value)->toBe('deadline');
    $this->post('/yonetim/takvim', ['title' => 'Hatalı', 'type' => 'meeting', 'starts_at' => '2027-03-20 14:00', 'ends_at' => '2027-03-19 10:00'])->assertSessionHasErrors('ends_at');

    // Eğitmen takvimi görür (kendi içeriği) ama kayıt ekleyemez/silemez
    $this->actingAs($this->teacher)->get('/yonetim/takvim?ay=2027-03')->assertOk()->assertSee('Üç Günlük Kamp')->assertDontSee('Yeni takvim kaydı');
    $this->post('/yonetim/takvim', ['title' => 'X', 'type' => 'meeting', 'starts_at' => '2027-03-20 14:00'])->assertForbidden();
    $this->delete('/yonetim/takvim/'.$entry->id)->assertForbidden();

    $this->actingAs($this->admin)->delete('/yonetim/takvim/'.$entry->id)->assertRedirect();
    expect(CalendarEvent::count())->toBe(0);
    $this->get('/yonetim/takvim?ay=bozuk')->assertOk();
});

it('site etkinlik takvimi yalnız yayımlanmış, iptal olmayan, bitmemiş oturum günlerini gösterir', function () {
    $session = threeDaySession($this->event);
    $draft = Course::factory()->inPerson()->draft()->create(['title' => 'Taslak Etkinlik']);
    CourseSession::factory()->create(['course_id' => $draft->id, 'starts_at' => '2027-03-20 10:00', 'ends_at' => '2027-03-20 12:00']);
    $cancelledCourse = Course::factory()->inPerson()->create(['title' => 'İptal Edilen Atölye']);
    CourseSession::factory()->create(['course_id' => $cancelledCourse->id, 'starts_at' => '2027-03-22 10:00', 'ends_at' => '2027-03-22 12:00', 'status' => 'cancelled']);
    $onlineCourse = Course::factory()->create(['title' => 'Online Kurs Dersi']);
    Lesson::create(['course_id' => $onlineCourse->id, 'title' => 'Gizli Canlı Ders', 'type' => 'live', 'live_starts_at' => '2027-03-15 20:00']);

    $res = $this->get('/etkinlikler/takvim?ay=2027-03')->assertOk()->assertSee('Etkinlik takvimi')
        ->assertSee('Üç Günlük Kamp')->assertSee('/etkinlikler/'.$this->event->slug, false)
        ->assertDontSee('Taslak Etkinlik')->assertDontSee('İptal Edilen Atölye')->assertDontSee('Gizli Canlı Ders');
    // Biten gün (9 Mart) listelenmez, bugünkü ve sonraki gün listelenir
    $items = app(CalendarFeed::class)->public(Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31 23:59'));
    expect($items->pluck('date')->all())->toBe(['2027-03-10', '2027-03-11']);

    // Geçmiş ay istenirse bu ay gösterilir; ileri ay boş da olsa açılır
    $this->get('/etkinlikler/takvim?ay=2026-01')->assertOk()->assertSee('Mart 2027');
    $this->get('/etkinlikler/takvim?ay=2027-08')->assertOk()->assertSee('Ağustos 2027')->assertSee('Bu ay kayıt yok');
});

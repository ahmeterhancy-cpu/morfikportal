<?php

use App\Actions\Events\CancelTicket;
use App\Enums\WaitlistStatus;
use App\Events\WaitlistOffered;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Waitlist;
use App\Services\Cart\CartManager;
use App\Services\Events\WaitlistService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->teacher = User::factory()->create()->assignRole('egitmen');
    $this->assistant = User::factory()->create()->assignRole('asistan');
    $this->event = Course::factory()->inPerson()->create(['instructor_id' => $this->teacher->id]);
    $this->session = CourseSession::factory()->create(['course_id' => $this->event->id, 'capacity' => 2]);
});

function ticketFor(CourseSession $session, ?User $user = null): Ticket
{
    return Ticket::create(['user_id' => ($user ?? User::factory()->create())->id, 'course_session_id' => $session->id, 'code' => strtoupper(Illuminate\Support\Str::random(10))]);
}

function fillSession(CourseSession $session): array
{
    return [ticketFor($session), ticketFor($session)];
}

it('bekleme listesi yalnız dolu oturumda, tek kez ve bilet sahibi olmayan için', function () {
    $waitlist = app(WaitlistService::class);
    $user = User::factory()->create();

    expect(fn () => $waitlist->join($user, $this->session))->toThrow(InvalidArgumentException::class); // yer var

    [$t1] = fillSession($this->session);
    expect($waitlist->join($user, $this->session)->status)->toBe(WaitlistStatus::Waiting);
    $waitlist->join($user, $this->session);
    expect(Waitlist::count())->toBe(1);

    expect(fn () => $waitlist->join($t1->user, $this->session))->toThrow(InvalidArgumentException::class); // zaten bileti var

    config(['morfik.features.event_capacity' => false]);
    expect(fn () => $waitlist->join(User::factory()->create(), $this->session))->toThrow(InvalidArgumentException::class);
});

it('bilet iptali sıradakine 24 saatlik teklif verir (sıra: önce gelen)', function () {
    Event::fake([WaitlistOffered::class]);
    [$t1] = fillSession($this->session);
    $first = User::factory()->create();
    $second = User::factory()->create();
    $waitlist = app(WaitlistService::class);
    $waitlist->join($first, $this->session);
    $this->travel(5)->minutes();
    $waitlist->join($second, $this->session);

    app(CancelTicket::class)->handle($t1);

    $a = Waitlist::where('user_id', $first->id)->first();
    expect($a->status)->toBe(WaitlistStatus::Offered)->and($a->expires_at->diffInHours(now(), true))->toBeBetween(23, 24)
        ->and(Waitlist::where('user_id', $second->id)->first()->status)->toBe(WaitlistStatus::Waiting);
    Event::assertDispatched(WaitlistOffered::class, 1);

    app(CancelTicket::class)->handle($t1); // ikinci iptal çağrısı etkisiz
    expect(Waitlist::where('status', 'offered')->count())->toBe(1);
});

it('teklif süresince yer yalnız teklif alana satılır', function () {
    [$t1] = fillSession($this->session);
    $offered = User::factory()->create()->assignRole('ogrenci');
    $other = User::factory()->create()->assignRole('ogrenci');
    app(WaitlistService::class)->join($offered, $this->session);
    app(CancelTicket::class)->handle($t1); // 1 yer boş, teklif $offered'a

    $carts = app(CartManager::class);
    $this->actingAs($other);
    expect(fn () => $carts->add('course_session', $this->session->id))->toThrow(InvalidArgumentException::class);

    $this->actingAs($offered);
    expect($carts->add('course_session', $this->session->id))->not->toBeNull();

    // teklif süresi dolunca yer herkese açılır (başka bekleyen yoksa)
    $this->travel(25)->hours();
    expect(app(WaitlistService::class)->expireOffers())->toBe(1)->and(Waitlist::first()->status)->toBe(WaitlistStatus::Expired);
    $this->actingAs($other);
    expect($carts->add('course_session', $this->session->id))->not->toBeNull();
});

it('süresi dolan teklifin yeri sıradakine geçer', function () {
    [$t1] = fillSession($this->session);
    [$a, $b] = [User::factory()->create(), User::factory()->create()];
    $waitlist = app(WaitlistService::class);
    $waitlist->join($a, $this->session);
    $this->travel(1)->minute();
    $waitlist->join($b, $this->session);
    app(CancelTicket::class)->handle($t1);

    $this->travel(25)->hours();
    $waitlist->expireOffers();

    expect(Waitlist::where('user_id', $a->id)->first()->status)->toBe(WaitlistStatus::Expired)->and(Waitlist::where('user_id', $b->id)->first()->status)->toBe(WaitlistStatus::Offered);
});

it('teklif alan satın alınca kaydı satın aldı olur; bilet satışı kalan yeri düşürür', function () {
    [$t1] = fillSession($this->session);
    $user = User::factory()->create()->assignRole('ogrenci');
    app(WaitlistService::class)->join($user, $this->session);
    app(CancelTicket::class)->handle($t1);

    $order = App\Models\Order::factory()->create(['user_id' => $user->id, 'total' => 100]);
    $order->items()->create(['purchasable_type' => 'course_session', 'purchasable_id' => $this->session->id, 'title' => 'x', 'unit_price' => 100, 'total' => 100]);
    app(App\Actions\Checkout\CompleteOrder::class)->handle($order, 'fake', 'R1', 100);

    expect(Waitlist::first()->status)->toBe(WaitlistStatus::Converted)->and($this->session->remainingCapacity())->toBe(0);
});

it('kontenjan artınca bekleyene teklif gider', function () {
    fillSession($this->session);
    $user = User::factory()->create();
    app(WaitlistService::class)->join($user, $this->session);

    $this->actingAs($this->admin)->put('/yonetim/oturumlar/'.$this->session->id, ['starts_at' => '2030-01-01 10:00', 'ends_at' => '2030-01-01 16:00', 'capacity' => 3, 'waitlist_enabled' => '1'])->assertSessionHasNoErrors();

    expect(Waitlist::first()->status)->toBe(WaitlistStatus::Offered);
});

it('bekleme listesine katılma ve ayrılma rotaları çalışır; giriş zorunlu', function () {
    fillSession($this->session);
    $this->post('/etkinlikler/oturum/'.$this->session->id.'/bekleme-listesi')->assertRedirect('/giris');

    $user = User::factory()->create()->assignRole('ogrenci');
    $this->actingAs($user)->post('/etkinlikler/oturum/'.$this->session->id.'/bekleme-listesi')->assertSessionHas('status');
    $this->get('/panel/biletlerim')->assertSee('Bekleme listem')->assertSee('Sırada');
    $this->delete('/etkinlikler/oturum/'.$this->session->id.'/bekleme-listesi')->assertSessionHas('status');
    expect(Waitlist::count())->toBe(0);
});

it('biletlerim QR svg ve takvim dosyası verir; başkasının bileti 404', function () {
    $user = User::factory()->create()->assignRole('ogrenci');
    $ticket = ticketFor($this->session, $user);
    $this->actingAs($user);

    $this->get('/panel/biletlerim')->assertOk()->assertSee($ticket->code)->assertSee($this->event->title);
    $svg = $this->get('/panel/biletlerim/'.$ticket->id.'/qr.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    expect($svg->getContent())->toContain('<svg');
    $ics = $this->get('/panel/biletlerim/'.$ticket->id.'/takvim.ics')->assertOk();
    expect($ics->getContent())->toContain('BEGIN:VEVENT')->toContain('SUMMARY:');

    $this->actingAs(User::factory()->create())->get('/panel/biletlerim/'.$ticket->id.'/qr.svg')->assertNotFound();
});

it('yönetim: oturum ekle/sil; biletli oturum silinmez iptal edilir', function () {
    $this->actingAs($this->admin);
    $this->post("/yonetim/etkinlikler/{$this->event->id}/oturumlar", ['starts_at' => '2030-05-01 10:00', 'ends_at' => '2030-05-01 17:00', 'capacity' => 5, 'price' => '1.500', 'waitlist_enabled' => '1'])->assertSessionHasNoErrors();
    $new = $this->event->sessions()->orderByDesc('id')->first();
    expect($new->price)->toBe(150000)->and($new->capacity)->toBe(5);

    $this->post("/yonetim/etkinlikler/{$this->event->id}/oturumlar", ['starts_at' => '2030-05-01 10:00', 'ends_at' => '2030-05-01 09:00'])->assertSessionHasErrors('ends_at');

    $this->delete('/yonetim/oturumlar/'.$new->id);
    expect(CourseSession::find($new->id))->toBeNull();

    ticketFor($this->session);
    $this->delete('/yonetim/oturumlar/'.$this->session->id);
    expect($this->session->fresh()->status->value)->toBe('cancelled')->and($this->session->tickets()->count())->toBe(1);
    $this->get('/etkinlikler/'.$this->event->slug)->assertDontSee('Kontenjan');
});

it('yetki: asistan katılımcıyı görür ve yoklama alır ama oturum/bilet iptal edemez; eğitmen yalnız kendi etkinliği', function () {
    $ticket = ticketFor($this->session);
    $foreign = CourseSession::factory()->create(); // başka eğitmenin etkinliği

    $this->actingAs($this->assistant);
    $this->get('/yonetim/oturumlar/'.$this->session->id)->assertOk()->assertSee($ticket->user->name);
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris')->assertSessionHas('status');
    $this->post("/yonetim/etkinlikler/{$this->event->id}/oturumlar", ['starts_at' => '2030-05-01 10:00', 'ends_at' => '2030-05-01 17:00'])->assertForbidden();
    $this->post('/yonetim/biletler/'.$ticket->id.'/iptal')->assertForbidden();

    $this->actingAs($this->teacher);
    $this->get('/yonetim/oturumlar/'.$this->session->id)->assertOk();
    $this->get('/yonetim/oturumlar/'.$foreign->id)->assertForbidden();

    $this->actingAs(User::factory()->create()->assignRole('ogrenci'))->get('/yonetim/oturumlar/'.$this->session->id)->assertForbidden();
});

it('yoklama: giriş yap, çift giriş tek kayıt, geri al; QR sayfası da giriş yaptırır; iptal bilet girmez', function () {
    $ticket = ticketFor($this->session);
    $this->actingAs($this->assistant);

    $this->get('/yonetim/bilet/'.strtolower($ticket->code))->assertOk()->assertSee($ticket->user->name)->assertSee('Giriş yap');
    $this->post('/yonetim/bilet/'.$ticket->code.'/giris')->assertRedirect('/yonetim/bilet/'.$ticket->code);
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris'); // ikinci giriş
    expect($ticket->attendance()->count())->toBe(1)->and($ticket->fresh()->status->value)->toBe('used');
    $this->get('/yonetim/bilet/'.$ticket->code)->assertSee('Giriş zaten yapıldı');

    $this->delete('/yonetim/biletler/'.$ticket->id.'/giris');
    expect($ticket->attendance()->count())->toBe(0)->and($ticket->fresh()->status->value)->toBe('valid');

    $ticket->update(['status' => 'cancelled']);
    $this->post('/yonetim/biletler/'.$ticket->id.'/giris')->assertStatus(422);
});

it('yönetici bileti iptal edince bekleyene teklif gider', function () {
    [$t1] = fillSession($this->session);
    $user = User::factory()->create();
    app(WaitlistService::class)->join($user, $this->session);

    $this->actingAs($this->admin)->post('/yonetim/biletler/'.$t1->id.'/iptal')->assertSessionHas('status');

    expect($t1->fresh()->status->value)->toBe('cancelled')->and(Waitlist::first()->status)->toBe(WaitlistStatus::Offered);
});

it('katılımcı CSV indirilir', function () {
    $ticket = ticketFor($this->session);
    $response = $this->actingAs($this->admin)->get('/yonetim/oturumlar/'.$this->session->id.'/katilimcilar.csv')->assertOk();

    expect($response->streamedContent())->toContain('Ad soyad')->toContain($ticket->user->email)->toContain($ticket->code);
});

it('oturum listesi dolu/yer kalan bilgisi ve sekme görünür', function () {
    fillSession($this->session);
    $this->actingAs($this->admin)->get("/yonetim/etkinlikler/{$this->event->id}/oturumlar")->assertOk()->assertSee('2 / 2')->assertSee('Oturumlar');
    $this->get("/yonetim/etkinlikler/{$this->event->id}")->assertOk()->assertSee('Oturumlar');
});

it('canlı online etkinlik: listede ayrı filtre, mekân yerine "Canlı online"; bağlantı yalnız bilet sahibine ve başlamadan kısa süre önce', function () {
    $this->event->update(['title' => 'Yüz Yüze Atölye', 'status' => 'published', 'published_at' => now()]);
    $online = Course::factory()->inPerson()->create(['title' => 'Evrensel Kuantum Yasaları', 'is_live_online' => true, 'status' => 'published', 'published_at' => now()]);
    $start = now()->addDays(3)->setTime(19, 0);
    $s = CourseSession::factory()->create(['course_id' => $online->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(3), 'venue' => null, 'meeting_url' => 'https://zoom.us/j/123']);

    $this->get('/etkinlikler?bicim=online')->assertOk()->assertSee('Evrensel Kuantum Yasaları')->assertSee('Canlı online')->assertDontSee('Yüz Yüze Atölye');
    $this->get('/etkinlikler?bicim=yuz-yuze')->assertOk()->assertDontSee('Evrensel Kuantum Yasaları');
    $this->get('/etkinlikler/'.$online->slug)->assertOk()->assertSee('Canlı online eğitim')->assertSee('OnlineEventAttendanceMode', false)->assertDontSee('zoom.us/j/123');

    $student = User::factory()->create()->assignRole('ogrenci');
    ticketFor($s, $student);
    $this->actingAs($student)->get('/panel/biletlerim')->assertOk()->assertSee('Katılım bağlantısı başlamadan')->assertDontSee('zoom.us/j/123')->assertDontSee('Bilet QR kodu');

    $this->travelTo($start->copy()->subMinutes(10));
    $this->get('/panel/biletlerim')->assertSee('Eğitime katıl')->assertSee('https://zoom.us/j/123');
    expect($this->get('/panel/biletlerim/'.$student->tickets()->first()->id.'/takvim.ics')->getContent())->toContain('Canlı online');
});

it('yönetim: etkinlik canlı online işaretlenir, oturuma toplantı bağlantısı girilir', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/etkinlikler/'.$this->event->id)->assertOk()->assertSee('Canlı online eğitim');
    $this->get('/yonetim/etkinlikler/'.$this->event->id.'/oturumlar')->assertOk()->assertSee('Online toplantı bağlantısı');
});

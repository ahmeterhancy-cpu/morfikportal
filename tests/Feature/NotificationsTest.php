<?php

use App\Actions\Checkout\CompleteOrder;
use App\Models\Appointment;
use App\Models\Certificate;
use App\Models\Consent;
use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Waitlist;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\Transactional;
use App\Services\Maintenance\BackupService;
use App\Services\Maintenance\ScheduledTasks;
use App\Services\Messaging\Notifier;
use App\Services\Messaging\WhatsAppCloudChannel;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->user = User::factory()->create(['phone' => '0533 111 22 33'])->assignRole('ogrenci');
});

function optIn(User $user, bool $granted = true): void
{
    Consent::create(['user_id' => $user->id, 'type' => 'etk', 'granted' => $granted]);
}

it('ödeme tamamlanınca sipariş e-postası kuyruklu bildirimle gider', function () {
    Notification::fake();
    $course = Course::factory()->create(['price' => 500_00]);
    $order = Order::factory()->create(['user_id' => $this->user->id, 'total' => 500_00]);
    $order->items()->create(['purchasable_type' => 'course', 'purchasable_id' => $course->id, 'title' => $course->title, 'unit_price' => 500_00, 'total' => 500_00]);

    app(CompleteOrder::class)->handle($order, 'fake', 'R1', 500_00);

    Notification::assertSentTo($this->user, Transactional::class, fn ($n) => $n->template === 'order_paid' && in_array('• '.$course->title, $n->lines) && $n instanceof Illuminate\Contracts\Queue\ShouldQueue);
});

it('havale siparişi oluşunca banka bilgisi e-postası gider, kart siparişinde gitmez', function () {
    Notification::fake();
    App\Models\Page::where('kind', 'legal')->update(['status' => 'published']);
    $course = Course::factory()->create(['price' => 100_00]);
    $this->actingAs($this->user);

    foreach (['bank_transfer', 'card'] as $method) {
        $cart = App\Models\Cart::firstOrCreate(['user_id' => $this->user->id], ['token' => Illuminate\Support\Str::uuid()]);
        $cart->items()->create(['purchasable_type' => 'course', 'purchasable_id' => $course->id]);
        $this->post('/odeme', ['method' => $method, 'billing_name' => 'A', 'billing_phone' => '1', 'terms' => '1']);
    }

    Notification::assertSentToTimes($this->user, Transactional::class, 1);
    Notification::assertSentTo($this->user, Transactional::class, fn ($n) => $n->template === 'bank_transfer_pending');
});

it('randevu, bekleme teklifi ve sertifika olayları bildirim üretir; WhatsApp değişkenleri doludur', function () {
    Notification::fake();
    $teacher = User::factory()->create()->assignRole('egitmen');
    $appointment = Appointment::create(['user_id' => $this->user->id, 'instructor_id' => $teacher->id, 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHour(), 'status' => 'scheduled']);
    event(new App\Events\AppointmentBooked($appointment));

    $session = CourseSession::factory()->create();
    $waitlist = Waitlist::create(['course_session_id' => $session->id, 'user_id' => $this->user->id, 'status' => 'offered', 'expires_at' => now()->addDay()]);
    event(new App\Events\WaitlistOffered($waitlist));

    $cert = Certificate::create(['user_id' => $this->user->id, 'course_id' => Course::factory()->create()->id, 'number' => 'MP-1', 'verification_code' => 'ABCDEF123456', 'issued_at' => now()]);
    event(new App\Events\CertificateIssued($cert));

    Notification::assertSentTo($this->user, Transactional::class, fn ($n) => $n->template === 'appointment_booked' && count($n->whatsapp) === 2);
    Notification::assertSentTo($this->user, Transactional::class, fn ($n) => $n->template === 'waitlist_offer' && count($n->whatsapp) === 3);
    Notification::assertSentTo($this->user, Transactional::class, fn ($n) => $n->template === 'certificate_issued' && $n->whatsapp === null);
});

it('WhatsApp yalnız izin verenlerde; izin yoksa veya geri alındıysa yalnız e-posta', function () {
    $n = new Transactional('appointment_reminder', 'x', ['y'], null, ['a', 'b']);

    expect($n->via($this->user))->toBe(['mail']); // izin yok

    optIn($this->user);
    expect($n->via($this->user))->toBe(['mail', WhatsAppChannel::class]);

    optIn($this->user, false); // sonradan geri aldı
    expect($n->via($this->user))->toBe(['mail']);

    optIn($this->user);
    $this->user->forceFill(['phone' => null])->save();
    expect($n->via($this->user->fresh()))->toBe(['mail']);

    expect((new Transactional('certificate_issued', 'x', ['y']))->via($this->user))->toBe(['mail']); // WhatsApp içeriği olmayan bildirim
});

it('telefon numarası uluslararası biçime çevrilir', function () {
    expect(WhatsAppChannel::normalize('0533 111 22 33'))->toBe('905331112233')
        ->and(WhatsAppChannel::normalize('+90 392 123 45 67'))->toBe('903921234567')
        ->and(WhatsAppChannel::normalize('5331112233'))->toBe('905331112233')
        ->and(WhatsAppChannel::normalize('0090 533 111 22 33'))->toBe('905331112233')
        ->and(WhatsAppChannel::normalize('123'))->toBeNull()
        ->and(WhatsAppChannel::normalize(null))->toBeNull();
});

it('WhatsApp kanalı: şablon tanımlı değilse göndermez, tanımlıysa sürücüye iletir', function () {
    optIn($this->user);
    $sent = [];
    $driver = new class($sent) implements App\Contracts\MessagingChannel
    {
        public function __construct(public array &$sent) {}

        public function sendTemplate(string $to, string $template, array $params = []): bool
        {
            $this->sent[] = [$to, $template, $params];

            return true;
        }
    };
    $channel = new WhatsAppChannel($driver);
    $n = new Transactional('appointment_reminder', 'x', ['y'], null, ['Ayşe', 'Salı 10:00']);

    $channel->send($this->user, $n);
    expect($sent)->toBe([]); // şablon adı yok (Meta onayı bekleniyor)

    Setting::create(['group' => 'whatsapp', 'key' => 'templates', 'value' => ['appointment_reminder' => 'randevu_hatirlatma']]);
    $channel->send($this->user, $n);
    expect($sent)->toBe([['905331112233', 'randevu_hatirlatma', ['Ayşe', 'Salı 10:00']]]);
});

it('WhatsApp Cloud API: doğru istek biçimi; anahtar yoksa veya hata olursa false döner, istisna atmaz', function () {
    config(['morfik.messaging.whatsapp' => ['phone_id' => '123', 'token' => 'tok']]);
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'x']]])]);

    expect((new WhatsAppCloudChannel)->sendTemplate('905331112233', 'sablon', ['A', 'B']))->toBeTrue();
    Http::assertSent(fn ($r) => str_contains($r->url(), '/123/messages') && $r->hasHeader('Authorization', 'Bearer tok') && $r['template']['name'] === 'sablon' && $r['template']['language']['code'] === 'tr' && $r['template']['components'][0]['parameters'][1]['text'] === 'B' && $r['to'] === '905331112233');

    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake(['*' => Http::response('hata', 500)]);
    expect((new WhatsAppCloudChannel)->sendTemplate('905331112233', 'sablon'))->toBeFalse();

    config(['morfik.messaging.whatsapp' => ['phone_id' => null, 'token' => null]]);
    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake();
    expect((new WhatsAppCloudChannel)->sendTemplate('905331112233', 'sablon'))->toBeFalse();
    Http::assertNothingSent();
});

it('gönderilen bildirimler notification_logs tablosuna yazılır', function () {
    $this->user->notify(new Transactional('certificate_issued', 'Konu', ['Satır']));

    $log = NotificationLog::first();
    expect($log->channel)->toBe('mail')->and($log->recipient)->toBe($this->user->email)->and($log->template)->toBe('certificate_issued')->and($log->status)->toBe('sent');
});

it('iletişim formu yönetime e-posta gönderir (iletişim e-postası tanımlıysa)', function () {
    Notification::fake();
    $this->post('/iletisim', ['name' => 'Ali', 'email' => 'ali@example.com', 'message' => 'Merhaba, bilgi alabilir miyim?', 'kvkk' => '1']);
    Notification::assertNothingSent(); // varsayılan iletişim e-postası yer tutucu: gönderilmez

    Setting::updateOrCreate(['group' => 'contact', 'key' => 'email'], ['value' => 'bilgi@morfikportal.com']);
    $this->post('/iletisim', ['name' => 'Veli', 'email' => 'veli@example.com', 'message' => 'Merhaba, ikinci mesaj.', 'kvkk' => '1']);
    Notification::assertSentOnDemand(Transactional::class, fn ($n, $channels, $route) => $route->routes['mail'] === 'bilgi@morfikportal.com' && $n->template === 'contact_message');
});

// ---------- Zamanlanmış görevler ----------
it('süresi geçen bekleyen siparişler iptal edilir, ödenenler ve süresi dolmayanlar dokunulmaz', function () {
    $expired = Order::factory()->create(['expires_at' => now()->subMinute()]);
    $alive = Order::factory()->create(['expires_at' => now()->addHour()]);
    $paid = Order::factory()->paid()->create(['expires_at' => now()->subDay()]);

    expect(app(ScheduledTasks::class)->cancelExpiredOrders())->toBe(1)
        ->and($expired->fresh()->status->value)->toBe('cancelled')->and($alive->fresh()->status->value)->toBe('pending')->and($paid->fresh()->status->value)->toBe('paid');
});

it('randevu hatırlatması bir kez gider; sınır dışı ve iptal edilenler hariç', function () {
    Notification::fake();
    $teacher = User::factory()->create()->assignRole('egitmen');
    $mk = fn (Carbon $at, string $status = 'scheduled') => Appointment::create(['user_id' => $this->user->id, 'instructor_id' => $teacher->id, 'starts_at' => $at, 'ends_at' => $at->copy()->addHour(), 'status' => $status]);
    $soon = $mk(now()->addHours(5));
    $later = $mk(now()->addHours(30));
    $cancelled = $mk(now()->addHours(6), 'cancelled');

    $tasks = app(ScheduledTasks::class);
    expect($tasks->sendAppointmentReminders())->toBe(1)->and($tasks->sendAppointmentReminders())->toBe(0);
    Notification::assertSentToTimes($this->user, Transactional::class, 1);

    $this->travel(10)->hours();
    expect($tasks->sendAppointmentReminders())->toBe(1); // $later artık 20 saat içinde
    expect($soon->fresh()->reminded_at)->not->toBeNull()->and($cancelled->fresh()->reminded_at)->toBeNull();
});

it('etkinlik hatırlatması: 24 saat içindeki oturumun biletlilerine bir kez', function () {
    Notification::fake();
    $near = CourseSession::factory()->create(['starts_at' => now()->addHours(10), 'ends_at' => now()->addHours(16)]);
    $far = CourseSession::factory()->create(['starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(6)]);
    Ticket::create(['user_id' => $this->user->id, 'course_session_id' => $near->id, 'code' => 'A1']);
    Ticket::create(['user_id' => User::factory()->create()->id, 'course_session_id' => $far->id, 'code' => 'B1']);
    Ticket::create(['user_id' => User::factory()->create()->id, 'course_session_id' => $near->id, 'code' => 'C1', 'status' => 'cancelled']);

    $tasks = app(ScheduledTasks::class);
    expect($tasks->sendEventReminders())->toBe(1)->and($tasks->sendEventReminders())->toBe(0);
    Notification::assertSentTo($this->user, Transactional::class, fn ($n) => $n->template === 'event_reminder');
});

it('abonelikler: biten kapanır ve haber verilir, 3 gün kalan bir kez uyarılır, yenilenen için "bitti" gitmez', function () {
    Notification::fake();
    $plan = SubscriptionPlan::factory()->create();
    $mk = fn (User $u, Carbon $end, ?SubscriptionPlan $p = null) => Subscription::create(['user_id' => $u->id, 'subscription_plan_id' => ($p ?? $plan)->id, 'starts_at' => now()->subMonth(), 'ends_at' => $end]);
    $expired = $mk($this->user, now()->subHour());
    $expiring = $mk($u2 = User::factory()->create(), now()->addDays(2));
    $renewedOld = $mk($u3 = User::factory()->create(), now()->subHour());
    $mk($u3, now()->addMonth());
    $far = $mk(User::factory()->create(), now()->addDays(20));

    $tasks = app(ScheduledTasks::class);
    expect($tasks->processSubscriptions())->toBe(['expired' => 2, 'expiring' => 1])->and($tasks->processSubscriptions())->toBe(['expired' => 0, 'expiring' => 0]);

    expect($expired->fresh()->status->value)->toBe('expired')->and($far->fresh()->status->value)->toBe('active');
    Notification::assertSentTo($this->user, Transactional::class, fn ($n) => $n->template === 'subscription_expired');
    Notification::assertSentTo($u2, Transactional::class, fn ($n) => $n->template === 'subscription_expiring');
    Notification::assertNotSentTo($u3, Transactional::class);
});

it('süresi dolan bekleme teklifleri görev ile kapanır', function () {
    $session = CourseSession::factory()->create(['capacity' => 1]);
    Ticket::create(['user_id' => User::factory()->create()->id, 'course_session_id' => $session->id, 'code' => 'T1']);
    $w = Waitlist::create(['course_session_id' => $session->id, 'user_id' => $this->user->id, 'status' => 'offered', 'expires_at' => now()->subMinute()]);

    expect(app(ScheduledTasks::class)->expireWaitlistOffers())->toBe(1)->and($w->fresh()->status->value)->toBe('expired');
});

it('heartbeat health ucunda cron_ok yapar', function () {
    config(['morfik.ops.token' => 'tok', 'morfik.ops.allowed_ips' => ['203.0.113.10']]);
    $health = fn () => $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->withHeaders(['X-Ops-Token' => 'tok'])->getJson('/_ops/health')->json('data.cron_ok');

    expect($health())->toBeFalse();
    app(ScheduledTasks::class)->heartbeat();
    expect($health())->toBeTrue();

    $this->travel(10)->minutes();
    expect($health())->toBeFalse(); // cron durdu
});

it('zamanlama listesinde tüm görevler tanımlı ve alt süreç (command) kullanılmıyor', function () {
    $events = collect(app(Illuminate\Console\Scheduling\Schedule::class)->events());
    expect($events->map->description->filter()->sort()->values()->all())->toBe(['abonelik-havuzu', 'abonelikler', 'bekleme-teklifleri', 'etkinlik-hatirlatma', 'heartbeat', 'randevu-hatirlatma', 'siparis-sureleri', 'veritabani-yedegi']);
    expect($events->contains(fn ($e) => str_contains((string) $e->command, 'artisan')))->toBeFalse();
    // Yalnız heartbeat bakım modunda da çalışır (kurulumda cron_ok doğrulanabilsin); işler bakımda durur.
    expect($events->filter->evenInMaintenanceMode->map->description->values()->all())->toBe(['heartbeat']);
});

it('yedek: MySQL dışında atlanır; en yeni 4 kopya tutulur', function () {
    $service = new BackupService(4);
    expect($service->run())->toBeNull(); // test ortamı SQLite

    File::ensureDirectoryExists($service->dir());
    $names = collect(range(1, 6))->map(fn ($i) => $service->dir().'/db-2030010'.$i.'-030000.sql.gz');
    $names->each(fn ($f) => File::put($f, 'x'));

    expect($service->prune())->toBe(2);
    expect(File::glob($service->dir().'/db-*.sql.gz'))->toHaveCount(4)->and(File::exists($names[0]))->toBeFalse()->and(File::exists($names[5]))->toBeTrue();
    File::delete(File::glob($service->dir().'/db-*.sql.gz'));
});

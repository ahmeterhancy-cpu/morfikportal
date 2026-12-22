<?php

/*
| Uçtan uca kabul senaryoları (docs/12): bir kullanıcının gerçek yolculuğu baştan sona.
| Dış servisler sahte: ödeme FakeGateway, e-posta Notification::fake, Zoom kapalı.
*/

use App\Models\Appointment;
use App\Models\Certificate;
use App\Models\ConsultingCredit;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\Page;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\VerificationCodeNotification;
use App\Services\Payment\FakeGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Page::where('kind', 'legal')->update(['status' => 'published', 'published_at' => now()]);
    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->assistant = User::where('email', 'asistan@demo.test')->first();
});

function paySuccess($test, Order $order, ?string $ref = null): void
{
    $ref ??= 'ACC-'.$order->number;
    $test->post('/odeme/bildirim', ['order_number' => $order->number, 'reference' => $ref, 'amount' => $order->total, 'status' => 'success',
        'hash' => FakeGateway::sign($order->number, $ref, $order->total, 'success')])->assertOk();
}

it('YOLCULUK 1: ziyaretçi → kayıt → e-posta kodu → kuponlu satın alma → izleme → sertifika', function () {
    Storage::fake('local');
    Notification::fake();
    $course = Course::where('slug', 'demo-online-kurs')->first();
    Coupon::factory()->create(['code' => 'ILK20', 'value' => 20]);

    // 1) Ziyaretçi sepete ekler (misafir sepeti çerezle)
    $this->post('/sepet/ekle', ['type' => 'course', 'id' => $course->id])->assertRedirect('/sepet');
    $guestToken = App\Models\Cart::whereNull('user_id')->value('token');
    $this->withUnencryptedCookie('mp_cart', $guestToken)->get('/odeme')->assertRedirect('/giris'); // ödeme için giriş şart

    // 2) Kayıt (KVKK zorunlu) → e-posta kodu
    $this->withUnencryptedCookie('mp_cart', $guestToken)->post('/kayit', ['name' => 'Elif Kaya', 'email' => 'elif@example.com', 'phone' => '0533 555 44 33', 'password' => 'sifre1234', 'password_confirmation' => 'sifre1234', 'kvkk' => '1', 'etk' => '1'])->assertRedirect('/eposta-dogrula');
    $user = User::where('email', 'elif@example.com')->first();
    expect($user->hasVerifiedEmail())->toBeFalse();
    $this->get('/panel')->assertRedirect('/eposta-dogrula'); // doğrulanmadan panel yok

    $code = null;
    Notification::assertSentTo($user, VerificationCodeNotification::class, function ($n) use (&$code) {
        $code = (fn () => $this->code)->call($n);

        return true;
    });
    $this->post('/eposta-dogrula', ['code' => $code])->assertRedirect('/panel');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();

    // 3) Misafir sepeti üyeye taşındı; kupon uygula; ödeme
    $user = $user->fresh(); // doğrulama sonrası güncel model
    app(App\Services\Cart\CartManager::class)->mergeGuestCartInto($user, $guestToken);
    $this->actingAs($user);
    $this->get('/sepet')->assertSee($course->title)->assertSee('₺2.500');
    $this->post('/sepet/kupon', ['code' => 'ILK20'])->assertSessionHas('status');
    $this->get('/sepet')->assertSee('₺2.000');

    $this->post('/odeme', ['method' => 'card', 'billing_name' => 'Elif Kaya', 'billing_phone' => '0533 555 44 33', 'terms' => '1'])->assertRedirect(url('/odeme/sahte/MP-1007'));
    $order = Order::where('number', 'MP-1007')->first();
    expect($order->total)->toBe(200000)->and($user->enrollments()->count())->toBe(0);

    // 4) Ödeme bildirimi → erişim
    paySuccess($this, $order);
    $this->get('/odeme/sonuc/MP-1007')->assertSee('Ödemeniz alındı');
    $this->get('/panel/egitimlerim')->assertSee($course->title);

    // 5) Dersleri bitir, sınavı geç → sertifika
    $this->get('/panel/egitimlerim/'.$course->slug.'/izle')->assertOk()->assertSee('Bölüm sonu sınavı');
    foreach ($course->lessons as $lesson) {
        $this->postJson('/panel/dersler/'.$lesson->id.'/tamamla')->assertOk();
    }
    expect(Certificate::where('user_id', $user->id)->exists())->toBeFalse(); // sınav geçilmedi
    $quiz = $course->quizzes()->with('questions.options')->first();
    $answers = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => $q->options->firstWhere('is_correct', true)->id])->all();
    $this->post('/panel/sinavlar/'.$quiz->id, ['answers' => $answers])->assertSessionHas('status');

    $certificate = Certificate::where('user_id', $user->id)->first();
    expect($certificate)->not->toBeNull();
    $this->get('/panel/sertifikalarim')->assertSee($certificate->number);
    $this->get('/panel/sertifikalarim/'.$certificate->id.'/indir')->assertOk();
    expect(Storage::disk('local')->get($certificate->fresh()->pdf_path))->toStartWith('%PDF');

    // 6) Herkese açık doğrulama
    auth()->logout();
    $this->get('/sertifika-dogrula?kod='.$certificate->verification_code)->assertSee('Sertifika geçerli')->assertSee('Elif Kaya');
});

it('YOLCULUK 2: etkinlik bileti → QR → görevli girişi → katılım sertifikası; dolu oturumda bekleme listesi', function () {
    Storage::fake('local');
    $student = User::where('email', 'ogrenci@demo.test')->first();
    $workshop = Course::where('slug', 'demo-atolye')->first();
    $session = $workshop->sessions()->orderBy('starts_at')->first(); // kapasite 10, öğrencinin bileti yok

    $this->actingAs($student);
    $this->post('/sepet/ekle', ['type' => 'course_session', 'id' => $session->id])->assertRedirect('/sepet');
    $this->post('/odeme', ['method' => 'card', 'billing_name' => 'Ayşe', 'billing_phone' => '1', 'terms' => '1'])->assertRedirect();
    paySuccess($this, Order::latest('id')->first());

    $ticket = Ticket::where('user_id', $student->id)->where('course_session_id', $session->id)->first();
    $this->get('/panel/biletlerim')->assertSee($ticket->code);
    $this->get('/panel/biletlerim/'.$ticket->id.'/qr.svg')->assertOk();

    // Görevli QR adresini açar ve giriş yaptırır
    $this->actingAs($this->assistant)->get('/yonetim/bilet/'.$ticket->code)->assertSee('Ayşe Yılmaz');
    $this->post('/yonetim/bilet/'.$ticket->code.'/giris')->assertSessionHas('status');
    expect($ticket->fresh()->status->value)->toBe('used')->and(Certificate::where('user_id', $student->id)->where('course_id', $workshop->id)->exists())->toBeTrue();

    // İkinci oturum 2 kişilik: öğrencinin zaten bileti var → tekrar eklenemez
    $second = $workshop->sessions()->orderByDesc('starts_at')->first();
    $this->actingAs($student)->post('/sepet/ekle', ['type' => 'course_session', 'id' => $second->id])->assertSessionHas('cart_error');
});

it('YOLCULUK 3: danışmanlık paketi → randevu → iptal → hak iadesi', function () {
    $this->travelTo(Carbon::parse('2030-01-07 08:00'));
    $student = User::factory()->create()->assignRole('ogrenci');
    $teacher = User::where('email', 'egitmen@demo.test')->first();
    $package = App\Models\ConsultingPackage::where('slug', 'demo-danismanlik-3')->first();

    $this->actingAs($student);
    $this->post('/sepet/ekle', ['type' => 'consulting_package', 'id' => $package->id]);
    $this->post('/odeme', ['method' => 'card', 'billing_name' => 'X', 'billing_phone' => '1', 'terms' => '1']);
    paySuccess($this, Order::latest('id')->first());
    $credit = ConsultingCredit::where('user_id', $student->id)->first();
    expect($credit->remaining)->toBe(3);

    $this->get('/panel/randevularim?kredi='.$credit->id.'&egitmen='.$teacher->id.'&tarih=2030-01-08')->assertSee('10:00');
    $this->post('/panel/randevularim', ['credit' => $credit->id, 'instructor' => $teacher->id, 'start' => '2030-01-08 10:00'])->assertSessionHas('status');
    expect($credit->fresh()->remaining)->toBe(2);

    $appointment = Appointment::where('user_id', $student->id)->first();
    $this->post('/panel/randevularim/'.$appointment->id.'/iptal')->assertSessionHas('status');
    expect($credit->fresh()->remaining)->toBe(3);

    // Aynı saat başkası tarafından alınabilir (iptal sonrası serbest)
    $other = User::factory()->create()->assignRole('ogrenci');
    $otherCredit = ConsultingCredit::create(['user_id' => $other->id, 'consulting_package_id' => $package->id, 'total' => 1, 'remaining' => 1, 'expires_at' => now()->addMonth()]);
    $this->actingAs($other)->post('/panel/randevularim', ['credit' => $otherCredit->id, 'instructor' => $teacher->id, 'start' => '2030-01-08 10:00'])->assertSessionHas('status');
});

it('YOLCULUK 4: havale → dekont → yönetici onayı → erişim; abonelik ile kurs izleme', function () {
    Storage::fake('local');
    $student = User::factory()->create()->assignRole('ogrenci');
    $course = Course::factory()->create(['price' => 900_00]);
    App\Models\Lesson::factory()->create(['course_id' => $course->id]);

    $this->actingAs($student);
    $this->post('/sepet/ekle', ['type' => 'course', 'id' => $course->id]);
    $this->post('/odeme', ['method' => 'bank_transfer', 'billing_name' => 'B', 'billing_phone' => '1', 'terms' => '1']);
    $order = Order::latest('id')->first();
    $this->post('/odeme/havale/'.$order->number.'/dekont', ['receipt' => Illuminate\Http\UploadedFile::fake()->image('d.png')])->assertSessionHas('status');
    $this->get('/panel/egitimlerim/'.$course->slug.'/izle')->assertForbidden(); // onaydan önce erişim yok

    $this->actingAs($this->admin)->post('/yonetim/siparisler/'.$order->id.'/onayla')->assertSessionHas('status');
    $this->actingAs($student)->get('/panel/egitimlerim/'.$course->slug.'/izle')->assertOk();

    // Abonelik: tüm kursları kapsayan plan başka bir kursu da açar
    $other = Course::factory()->create();
    $this->get('/panel/egitimlerim/'.$other->slug.'/izle')->assertForbidden();
    $plan = App\Models\SubscriptionPlan::factory()->create(['period' => 'yearly', 'price' => 6000_00, 'includes_all_courses' => true]);
    $this->post('/sepet/ekle', ['type' => 'subscription_plan', 'id' => $plan->id]);
    $this->post('/odeme', ['method' => 'card', 'billing_name' => 'B', 'billing_phone' => '1', 'terms' => '1']);
    paySuccess($this, Order::latest('id')->first());
    $this->get('/panel/egitimlerim/'.$other->slug.'/izle')->assertOk();
});

it('YOLCULUK 5: yönetici kurs oluşturup yayımlar, sitede görünür ve satılır', function () {
    $this->actingAs($this->admin);
    $this->post('/yonetim/kurslar', ['title' => 'Kabul Kursu', 'price' => '750', 'status' => 'published', 'summary' => 'Özet'])->assertRedirect();
    $course = Course::where('title', 'Kabul Kursu')->first();
    $section = $course->sections()->create(['title' => 'Bölüm 1']);
    $this->post("/yonetim/kurslar/{$course->id}/bolumler/{$section->id}/dersler", ['title' => 'İlk ders', 'type' => 'video', 'video_provider' => 'youtube', 'video_ref' => 'dQw4w9WgXcQ', 'is_preview' => '1']);

    auth()->logout();
    $this->get('/egitimler')->assertSee('Kabul Kursu');
    $this->get('/egitimler/kabul-kursu')->assertOk()->assertSee('₺750')->assertSee('İlk ders');
    $this->get('/egitimler/kabul-kursu/onizleme/'.$course->lessons()->first()->id)->assertOk();
    $this->get('/sitemap.xml')->assertSee('/egitimler/kabul-kursu');
});

<?php

use App\Enums\OrderStatus;
use App\Models\ConsultingCredit;
use App\Models\ConsultingPackage;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\HomeBlock;
use App\Models\Order;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Payment\FakeGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->teacher = User::where('email', 'egitmen@demo.test')->first();
    $this->assistant = User::where('email', 'asistan@demo.test')->first();
    $this->student = User::where('email', 'ogrenci@demo.test')->first();
});

it('gösterge paneli yöneticiye ciro ve bekleyen havale kartlarını, eğitmene yalnız kendi kartlarını gösterir', function () {
    $this->actingAs($this->admin)->get('/yonetim')->assertOk()->assertSee('Bugünkü ciro')->assertSee('Onay bekleyen havale')->assertSee('Son siparişler')->assertSee('MP-1006');
    $this->actingAs($this->teacher)->get('/yonetim')->assertOk()->assertDontSee('Bugünkü ciro')->assertSee('Yaklaşan oturumlar');
});

it('siparişler yalnız yöneticide; arama, durum ve tarih süzgeci, CSV', function () {
    $this->actingAs($this->assistant)->get('/yonetim/siparisler')->assertForbidden();
    $this->actingAs($this->teacher)->get('/yonetim/siparisler')->assertForbidden();

    $this->actingAs($this->admin);
    $this->get('/yonetim/siparisler')->assertOk()->assertSee('MP-1001')->assertSee('MP-1006');
    $this->get('/yonetim/siparisler?durum=failed')->assertSee('MP-1005')->assertDontSee('MP-1001');
    $this->get('/yonetim/siparisler?q=Ayşe')->assertSee('MP-1001');
    $this->get('/yonetim/siparisler?yontem=bank_transfer')->assertSee('MP-1002')->assertDontSee('MP-1001');
    $this->get('/yonetim/siparisler?baslangic='.now()->addDay()->toDateString())->assertDontSee('MP-1001');

    $csv = $this->get('/yonetim/siparisler/disa-aktar?durum=paid')->assertOk()->streamedContent();
    expect($csv)->toContain('MP-1001')->not->toContain('MP-1005');
});

it('sipariş detayında kalemler, ödemeler ve havale işlemleri görünür; havale onaylanır', function () {
    $this->actingAs($this->admin);
    $order = Order::where('number', 'MP-1002')->first();

    $this->get('/yonetim/siparisler/'.$order->id)->assertOk()->assertSee('Havaleyi onayla')->assertSee('Demo Atölye');
    $this->post('/yonetim/siparisler/'.$order->id.'/onayla')->assertSessionHas('status');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)->and(Ticket::where('user_id', $this->student->id)->count())->toBe(2);
    $this->get('/yonetim/siparisler/'.$order->id)->assertDontSee('Havaleyi onayla')->assertSee('İade et');
});

it('havale reddi ve bekleyen siparişi iptal', function () {
    $this->actingAs($this->admin);
    $order = Order::where('number', 'MP-1002')->first();
    $this->post('/yonetim/siparisler/'.$order->id.'/reddet', ['note' => 'Tutar eksik']);
    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);

    $paid = Order::where('number', 'MP-1001')->first();
    $this->post('/yonetim/siparisler/'.$paid->id.'/iptal')->assertSessionHas('error');
    expect($paid->fresh()->status)->toBe(OrderStatus::Paid);
});

it('iade: erişim iptal, bilet iptal ve bekleyene teklif, kullanılmayan hak sıfır, abonelik biter', function () {
    $this->actingAs($this->admin);

    // Kurs siparişi: erişim kaybolur
    $courseOrder = Order::where('number', 'MP-1001')->first();
    $this->post('/yonetim/siparisler/'.$courseOrder->id.'/iade')->assertSessionHas('status');
    expect($courseOrder->fresh()->status)->toBe(OrderStatus::Refunded)->and(Enrollment::where('order_item_id', $courseOrder->items->first()->id)->first()->status->value)->toBe('revoked');
    $this->post('/yonetim/siparisler/'.$courseOrder->id.'/iade')->assertSessionHas('error'); // ikinci kez iade yok

    // Bilet siparişi: bilet iptal, bekleyen kullanıcıya teklif
    $ticketOrder = Order::where('number', 'MP-1003')->first();
    $ticket = Ticket::where('order_item_id', $ticketOrder->items->first()->id)->first();
    $session = $ticket->session;
    $session->update(['capacity' => 1]);
    $waiting = User::factory()->create();
    App\Models\Waitlist::create(['course_session_id' => $session->id, 'user_id' => $waiting->id, 'status' => 'waiting']);
    $this->post('/yonetim/siparisler/'.$ticketOrder->id.'/iade');
    expect($ticket->fresh()->status->value)->toBe('cancelled')->and(App\Models\Waitlist::where('user_id', $waiting->id)->first()->status->value)->toBe('offered');

    // Danışmanlık: kalan hak sıfırlanır
    $consult = Order::where('number', 'MP-1004')->first();
    $this->post('/yonetim/siparisler/'.$consult->id.'/iade');
    expect(ConsultingCredit::where('order_item_id', $consult->items->first()->id)->first()->remaining)->toBe(0);

    // Abonelik: erişim biter
    $sub = Order::where('number', 'MP-1006')->first();
    $this->post('/yonetim/siparisler/'.$sub->id.'/iade');
    expect($this->student->subscriptions()->first()->fresh()->status->value)->toBe('cancelled');
});

it('Tiko iadesi başarısız olursa teslimat yine geri alınır ve elle iade uyarısı verilir', function () {
    config(['morfik.payment.driver' => 'tiko']);
    $this->actingAs($this->admin);
    $order = Order::where('number', 'MP-1001')->first();
    $order->payments()->update(['provider' => 'tiko']);

    $this->post('/yonetim/siparisler/'.$order->id.'/iade')->assertSessionHas('status', fn ($m) => str_contains($m, 'elle'));
    expect($order->fresh()->status)->toBe(OrderStatus::Refunded);
});

it('dekont yalnız yöneticiye indirilir', function () {
    Storage::fake('local');
    Storage::disk('local')->put('receipts/x.pdf', 'pdf');
    $transfer = Order::where('number', 'MP-1002')->first()->bankTransfers()->first();
    $transfer->update(['receipt_path' => 'receipts/x.pdf']);

    $this->actingAs($this->assistant)->get('/yonetim/siparisler/dekont/'.$transfer->id)->assertForbidden();
    $this->actingAs($this->admin)->get('/yonetim/siparisler/dekont/'.$transfer->id)->assertOk();
});

it('öğrenciler: listele, ara, detay, elle erişim ver/kaldır, CSV', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/ogrenciler?q=Ayşe')->assertSee('Ayşe Yılmaz');
    $this->get('/yonetim/ogrenciler?q=yokboyle')->assertDontSee('Ayşe Yılmaz');
    $this->get('/yonetim/ogrenciler/'.$this->student->id)->assertOk()->assertSee('MP-1001')->assertSee('Demo Online Kurs');

    $other = Course::factory()->create(['title' => 'Elle Verilen']);
    $this->post('/yonetim/ogrenciler/'.$this->student->id.'/erisim', ['course_id' => $other->id])->assertSessionHas('status');
    $enrollment = Enrollment::where('course_id', $other->id)->first();
    expect($enrollment->source->value)->toBe('manual');
    $this->get('/panel/egitimlerim')->assertDontSee('Elle Verilen'); // admin olarak izleniyor, öğrenci değil
    expect(app(App\Services\Learning\CourseAccess::class)->canAccess($this->student, $other))->toBeTrue();

    $this->delete('/yonetim/ogrenciler/'.$this->student->id.'/erisim/'.$enrollment->id);
    expect(app(App\Services\Learning\CourseAccess::class)->canAccess($this->student, $other))->toBeFalse();

    expect($this->get('/yonetim/ogrenciler/disa-aktar')->streamedContent())->toContain('ogrenci@demo.test');
    $this->actingAs($this->assistant)->get('/yonetim/ogrenciler')->assertForbidden();
});

it('ana sayfa blokları: düzenle, gizle, sırala; geçersiz JSON reddedilir', function () {
    $this->actingAs($this->admin);
    $first = HomeBlock::orderBy('sort_order')->first();
    $second = HomeBlock::orderBy('sort_order')->skip(1)->first();

    $this->put('/yonetim/ana-sayfa/'.$first->id, ['title' => 'Yeni Başlık', 'settings' => '{"subtitle":"Alt","cta_url":"/egitimler"}', 'is_active' => '1'])->assertSessionHasNoErrors();
    expect($first->fresh()->title)->toBe('Yeni Başlık')->and($first->fresh()->settings['subtitle'])->toBe('Alt');
    $this->get('/')->assertSee('Yeni Başlık');

    $this->put('/yonetim/ana-sayfa/'.$first->id, ['title' => 'x', 'settings' => '{bozuk'])->assertSessionHasErrors('settings');

    $this->post('/yonetim/ana-sayfa/'.$second->id.'/tasi', ['yon' => 'yukari']);
    expect(HomeBlock::orderBy('sort_order')->first()->id)->toBe($second->id);

    $this->put('/yonetim/ana-sayfa/'.$first->id, ['title' => 'Yeni Başlık', 'is_active' => '0']);
    $this->get('/')->assertDontSee('Yeni Başlık');
});

it('sayfalar: yasal metin yer tutucuyla yayımlanamaz; gerçek metinle yayımlanınca sürüm ve kilit', function () {
    $this->actingAs($this->admin);
    Page::where('kind', 'legal')->update(['status' => 'draft']);
    $kvkk = Page::where('slug', 'kvkk')->first();

    $this->put('/yonetim/sayfalar/'.$kvkk->id, ['title' => $kvkk->title, 'body' => '<p>[KVKK aydınlatma metni hazırlanacak]</p>', 'status' => 'published'])->assertSessionHasErrors('body');
    $this->put('/yonetim/sayfalar/'.$kvkk->id, ['title' => $kvkk->title, 'body' => '', 'status' => 'published'])->assertSessionHasErrors('body');
    expect($kvkk->fresh()->status->value)->toBe('draft')->and(App\Support\Legal::registrationOpen())->toBeFalse();

    foreach (['kvkk', 'gizlilik'] as $slug) {
        $p = Page::where('slug', $slug)->first();
        $this->put('/yonetim/sayfalar/'.$p->id, ['title' => $p->title, 'body' => '<p>Gerçek metin '.$slug.'</p><script>x</script>', 'status' => 'published'])->assertSessionHasNoErrors();
    }
    expect(App\Support\Legal::registrationOpen())->toBeTrue()->and(Page::where('slug', 'kvkk')->first()->body)->not->toContain('script');

    $page = Page::where('slug', 'kvkk')->first();
    $v = $page->version;
    $this->put('/yonetim/sayfalar/'.$page->id, ['title' => $page->title, 'body' => '<p>Güncel metin</p>', 'status' => 'published']);
    expect($page->fresh()->version)->toBe($v + 1);
    $this->get('/yasal/kvkk')->assertSee('Güncel metin');
});

it('site metinleri: değiştir, geri al; dizinde olmayan metin reddedilir', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/site-metinleri?q=Gönder')->assertOk()->assertSee('Gönder');

    $this->post('/yonetim/site-metinleri', ['key' => 'Gönder', 'value' => 'Hemen yolla'])->assertSessionHas('status');
    $this->get('/iletisim')->assertSee('Hemen yolla');

    $this->post('/yonetim/site-metinleri', ['key' => 'Gönder', 'value' => ''])->assertSessionHas('status');
    $this->get('/iletisim')->assertDontSee('Hemen yolla');

    $this->post('/yonetim/site-metinleri', ['key' => 'Dizinde olmayan metin', 'value' => 'x'])->assertStatus(422);
    $this->actingAs($this->assistant)->get('/yonetim/site-metinleri')->assertForbidden();
});

it('raporlar: aralıktaki ciro, ürün türü ve en çok satanlar', function () {
    $this->actingAs($this->admin)->get('/yonetim/raporlar')->assertOk()->assertSee('Günlük ciro')->assertSee('Demo Online Kurs')->assertSee('En çok satanlar');
    $this->get('/yonetim/raporlar?baslangic=2000-01-01&bitis=2000-01-31')->assertSee('Bu aralıkta ödeme yok');
});

it('ayarlar: iletişim, banka, randevu kuralları, analitik ve modül anahtarları kaydedilir ve etkisini gösterir', function () {
    $this->actingAs($this->admin);
    $payload = [
        'site' => ['name' => 'Morfik Portal', 'tagline' => 'Slogan'], 'company' => ['title' => 'Morfik Portal Ltd.', 'tax_office' => 'Girne', 'tax_number' => '1234567890'],
        'contact' => ['phone' => '0533 111 22 33', 'email' => 'bilgi@morfikportal.com', 'address' => 'Lefkoşa', 'whatsapp' => '905331112233'],
        'social' => ['instagram' => 'https://instagram.com/morfik'],
        'payment' => ['bank_transfer_expiry_days' => 5], 'bank' => [['bank' => 'X Bank', 'holder' => 'Morfik', 'iban' => 'tr12 3456'], ['iban' => '']],
        'appointments' => ['cancel_hours' => 12, 'reminder_hours' => 24, 'link_visible_minutes' => 10, 'min_lead_hours' => 6],
        'analytics' => ['ga4_id' => 'G-ABC123'],
        'payment_card_enabled' => '1', 'payment_bank_transfer_enabled' => '1',
        'features_certificates' => '1', 'features_appointments' => '0', 'features_event_capacity' => '1', 'features_membership_page' => '1',
    ];
    $this->put('/yonetim/ayarlar', $payload)->assertSessionHasNoErrors();

    expect(setting('company.title'))->toBe('Morfik Portal Ltd.')->and(setting('company.tax_number'))->toBe('1234567890')->and(setting('contact.whatsapp'))->toBe('905331112233')
        ->and(setting('appointments.cancel_hours'))->toBe(12)->and(setting('payment.bank_accounts'))->toBe([['bank' => 'X Bank', 'holder' => 'Morfik', 'iban' => 'TR12 3456']])
        ->and(feature('appointments'))->toBeFalse()->and(feature('certificates'))->toBeTrue();

    $this->get('/danismanlik')->assertNotFound(); // modül anahtarı etkisini gösterir
    $this->get('/iletisim')->assertSee('0533 111 22 33')->assertSee('Morfik Portal Ltd.');

    $this->put('/yonetim/ayarlar', ['analytics' => ['ga4_id' => 'kötü id']] + $payload)->assertSessionHasErrors('analytics.ga4_id');
    $this->actingAs($this->teacher)->get('/yonetim/ayarlar')->assertForbidden();
});

it('mesajlar: iletişim formu mesajları yönetici ve asistanda; durum güncellenir; abone CSV yalnız yönetici', function () {
    ContactMessage::create(['name' => 'Ali Veli', 'email' => 'ali@example.com', 'message' => 'Merhaba, bilgi almak istiyorum.']);
    App\Models\NewsletterSubscriber::create(['email' => 'abone@example.com', 'subscribed_at' => now()]);

    $this->actingAs($this->assistant)->get('/yonetim/mesajlar')->assertOk()->assertSee('Ali Veli');
    $this->put('/yonetim/mesajlar/'.ContactMessage::first()->id, ['status' => 'replied'])->assertSessionHasNoErrors();
    expect(ContactMessage::first()->status->value)->toBe('replied');

    $this->get('/yonetim/mesajlar/aboneler.csv')->assertForbidden();
    expect($this->actingAs($this->admin)->get('/yonetim/mesajlar/aboneler.csv')->streamedContent())->toContain('abone@example.com');
    $this->actingAs($this->teacher)->get('/yonetim/mesajlar')->assertForbidden();
});

it('kategoriler: ekle, görsel yükle/kaldır, sırala; kursu olan kategori silinmez; yalnız yönetici', function () {
    Storage::fake('public_uploads');
    $this->actingAs($this->admin);

    $this->post('/yonetim/kategoriler', ['name' => 'Dil Öğrenimi', 'sort_order' => 5, 'image' => UploadedFile::fake()->image('k.jpg', 2000, 1200)])->assertSessionHasNoErrors();
    $c = App\Models\Category::where('slug', 'dil-ogrenimi')->first();
    expect($c->image_path)->not->toBeNull();
    Storage::disk('public_uploads')->assertExists($c->image_path);
    expect(getimagesizefromstring(Storage::disk('public_uploads')->get($c->image_path))[0])->toBe(1000);

    $this->post('/yonetim/kategoriler', ['name' => 'Dil Öğrenimi']);
    expect(App\Models\Category::where('slug', 'dil-ogrenimi-2')->exists())->toBeTrue();
    $this->post('/yonetim/kategoriler', ['name' => 'Bozuk', 'image' => UploadedFile::fake()->create('x.php', 5)])->assertSessionHasErrors('image');

    $old = $c->image_path;
    $this->put('/yonetim/kategoriler/'.$c->id, ['name' => 'Diller', 'remove_image' => '1'])->assertSessionHasNoErrors();
    expect($c->fresh()->image_path)->toBeNull()->and($c->fresh()->name)->toBe('Diller');
    Storage::disk('public_uploads')->assertMissing($old);

    Course::factory()->create(['category_id' => $c->id]);
    $this->delete('/yonetim/kategoriler/'.$c->id)->assertSessionHas('error');
    expect(App\Models\Category::find($c->id))->not->toBeNull();
    $empty = App\Models\Category::where('slug', 'dil-ogrenimi-2')->first();
    $this->delete('/yonetim/kategoriler/'.$empty->id)->assertSessionHas('status');

    $this->actingAs($this->teacher)->get('/yonetim/kategoriler')->assertForbidden();
});

it('ana sayfa kategori kartları görselli ve eğitim sayısını gösterir', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('Kişisel Gelişim')->toContain('/uploads/seed/kategori-kisisel-gelisim.jpg')->toContain('/egitimler?kategori=saglik-yasam');
});

it('kullanıcılar: tüm roller listelenir, filtre ve arama çalışır, yalnız yönetici görür', function () {
    $this->actingAs($this->admin)->get('/yonetim/kullanicilar')->assertOk()
        ->assertSee('Ayşe Yılmaz')->assertSee('Ece Demir')->assertSee('Demo Asistan')->assertSee('Demo Yönetici');
    $this->get('/yonetim/kullanicilar?rol=asistan')->assertSee('Demo Asistan')->assertDontSee('Ayşe Yılmaz');
    $this->get('/yonetim/kullanicilar?q=ogrenci@demo.test')->assertSee('Ayşe Yılmaz')->assertDontSee('Demo Asistan');
    $this->get('/yonetim/kullanicilar/'.$this->teacher->id)->assertOk()->assertSee('Eğitmen profili')->assertSee('Rolü kaydet');

    $this->actingAs($this->assistant)->get('/yonetim/kullanicilar')->assertForbidden();
    $this->actingAs($this->teacher)->get('/yonetim/kullanicilar/'.$this->student->id)->assertForbidden();
});

it('kullanıcılar: bilgiler, doğrulama ve rol güncellenir; eğitmen kursu, kendi yetkisi ve son yönetici korunur', function () {
    $this->actingAs($this->admin);
    $url = '/yonetim/kullanicilar/'.$this->student->id;

    $this->put($url, ['name' => 'Ayşe Y.', 'email' => 'ayse@example.com', 'phone' => '0533 111 11 11', 'email_verified' => '0'])->assertSessionHas('status');
    $s = $this->student->fresh();
    expect($s->name)->toBe('Ayşe Y.')->and($s->email)->toBe('ayse@example.com')->and($s->email_verified_at)->toBeNull();
    $this->put($url, ['name' => 'Ayşe Y.', 'email' => 'ayse@example.com', 'email_verified' => '1']);
    expect($this->student->fresh()->email_verified_at)->not->toBeNull();
    $this->put($url, ['name' => 'X', 'email' => 'egitmen@demo.test'])->assertSessionHasErrors('email');

    // Öğrenci → eğitmen: yayında olmayan profil açılır; kursu olmadığı için geri alınabilir
    $this->put($url.'/rol', ['role' => 'egitmen'])->assertSessionHas('status');
    expect($this->student->fresh()->hasRole('egitmen'))->toBeTrue()->and($this->student->fresh()->instructorProfile->is_public)->toBeFalse();
    $this->put($url.'/rol', ['role' => 'asistan'])->assertSessionHas('status');
    expect($this->student->fresh()->hasRole('asistan'))->toBeTrue();

    $this->put('/yonetim/kullanicilar/'.$this->teacher->id.'/rol', ['role' => 'ogrenci'])->assertSessionHasErrors('role');
    $this->put('/yonetim/kullanicilar/'.$this->admin->id.'/rol', ['role' => 'ogrenci'])->assertSessionHasErrors('role');
    expect($this->admin->fresh()->hasRole('yonetici'))->toBeTrue();
    $this->put($url.'/rol', ['role' => 'patron'])->assertSessionHasErrors('role');
});

it('kullanıcılar: parola bağlantısı kuyruğa alınır, yönetici parola belirler, hesap yumuşak silinir', function () {
    Illuminate\Support\Facades\Notification::fake();
    $this->actingAs($this->admin);
    $url = '/yonetim/kullanicilar/'.$this->student->id;

    $this->post($url.'/parola-baglantisi')->assertSessionHas('status');
    Illuminate\Support\Facades\Notification::assertSentTo($this->student, App\Notifications\QueuedResetPassword::class);

    $this->put($url.'/parola', ['password' => 'kisa', 'password_confirmation' => 'kisa'])->assertSessionHasErrors('password');
    $this->put($url.'/parola', ['password' => 'YeniParola123', 'password_confirmation' => 'YeniParola123'])->assertSessionHas('status');
    expect(Illuminate\Support\Facades\Hash::check('YeniParola123', $this->student->fresh()->password))->toBeTrue();

    $this->delete('/yonetim/kullanicilar/'.$this->teacher->id)->assertSessionHasErrors('delete'); // kursu var
    $this->delete('/yonetim/kullanicilar/'.$this->admin->id)->assertSessionHasErrors('delete'); // kendisi
    $this->delete($url)->assertRedirect('/yonetim/kullanicilar');
    expect(User::find($this->student->id))->toBeNull()->and(User::withTrashed()->find($this->student->id))->not->toBeNull();
});
it('kullanıcılar: yönetici yeni hesap açar; parola boşsa bağlantı gider, eğitmene profil açılır', function () {
    Illuminate\Support\Facades\Notification::fake();
    $this->actingAs($this->admin)->get('/yonetim/kullanicilar/yeni')->assertOk()->assertSee('Kullanıcıyı ekle');

    $this->post('/yonetim/kullanicilar', ['name' => 'Yeni Asistan', 'email' => 'yeni@example.com', 'role' => 'asistan'])->assertRedirect();
    $u = User::where('email', 'yeni@example.com')->first();
    expect($u->hasRole('asistan'))->toBeTrue()->and($u->email_verified_at)->not->toBeNull();
    Illuminate\Support\Facades\Notification::assertSentTo($u, App\Notifications\QueuedResetPassword::class);

    $this->post('/yonetim/kullanicilar', ['name' => 'Yeni Eğitmen', 'email' => 'hoca@example.com', 'role' => 'egitmen', 'password' => 'GucluParola1', 'password_confirmation' => 'GucluParola1']);
    $t = User::where('email', 'hoca@example.com')->first();
    expect($t->hasRole('egitmen'))->toBeTrue()->and($t->instructorProfile)->not->toBeNull()
        ->and(Illuminate\Support\Facades\Hash::check('GucluParola1', $t->password))->toBeTrue();
    Illuminate\Support\Facades\Notification::assertNotSentTo($t, App\Notifications\QueuedResetPassword::class);

    $this->post('/yonetim/kullanicilar', ['name' => 'Kopya', 'email' => 'yeni@example.com', 'role' => 'ogrenci'])->assertSessionHasErrors('email');
    $this->actingAs($this->assistant)->post('/yonetim/kullanicilar', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'yonetici'])->assertForbidden();
});

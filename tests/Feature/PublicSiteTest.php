<?php

use App\Models\Category;
use App\Models\Consent;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\CourseSession;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('tüm herkese açık sayfalar açılır', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/', '/egitimler', '/etkinlikler', '/danismanlik', '/uyelik', '/kitaplar', '/hakkimizda', '/sss', '/iletisim', '/sertifika-dogrula', '/yasal/kvkk', '/sitemap.xml', '/robots.txt']);

it('ana sayfa başlığı site adını yalnız bir kez içerir', function () {
    expect($this->get('/')->getContent())->toContain('<title>Morfik Portal</title>');
});

it('ana sayfa blokları veritabanından gelir', function () {
    $this->get('/')->assertSee('Öne çıkan eğitimler')->assertSee('Demo Online Kurs')->assertSee('Yaklaşan etkinlikler')->assertSee('Demo Atölye')
        ->assertSee('application/ld+json', false)->assertSee('Organization', false);
});

it('eğitim listesi arama, kategori ve sıralama yapar', function () {
    $cat = Category::factory()->create(['slug' => 'ozel']);
    Course::factory()->create(['title' => 'Zebra Kursu', 'category_id' => $cat->id, 'price' => 100_00]);
    Course::factory()->create(['title' => 'Aslan Kursu', 'price' => 900_00]);
    Course::factory()->draft()->create(['title' => 'Gizli Taslak']);

    $this->get('/egitimler?q=Zebra')->assertSee('Zebra Kursu')->assertDontSee('Aslan Kursu');
    $this->get('/egitimler?kategori=ozel')->assertSee('Zebra Kursu')->assertDontSee('Aslan Kursu');
    $this->get('/egitimler')->assertDontSee('Gizli Taslak')->assertDontSee('Demo Atölye');
    $this->get('/egitimler?sirala=fiyat-azalan')->assertSeeInOrder(['Aslan Kursu', 'Zebra Kursu']);
    $this->get('/egitimler?q=yokboyle')->assertSee('Eğitim bulunamadı');
});

it('kurs detayı müfredat, JSON-LD ve satın alma formu içerir; taslak 404', function () {
    $this->get('/egitimler/demo-online-kurs')->assertOk()->assertSee('Müfredat')->assertSee('Önizleme')->assertSee('"@type":"Course"', false)
        ->assertSee('/sepet/ekle', false)->assertSee('₺2.500');

    $draft = Course::factory()->draft()->create();
    $this->get('/egitimler/'.$draft->slug)->assertNotFound();
    $this->get('/egitimler/demo-atolye')->assertNotFound(); // yüz yüze kurs /etkinlikler altında
});

it('etkinlik detayı oturumları, kontenjanı ve Event JSON-LD gösterir', function () {
    $this->get('/etkinlikler/demo-atolye')->assertOk()->assertSee('"@type":"Event"', false)->assertSee('Tarih seçin')->assertSee('1 yer kaldı');
});

it('dolu oturumda bekleme listesi görünür', function () {
    $session = CourseSession::first();
    foreach (range(1, $session->capacity) as $i) {
        App\Models\Ticket::create(['user_id' => App\Models\User::factory()->create()->id, 'course_session_id' => $session->id, 'code' => 'X'.$i]);
    }

    $this->get('/etkinlikler/demo-atolye')->assertSee('Kontenjan doldu')->assertSee('Bekleme listesine katıl');
});

it('kapalı modüllerin sayfaları 404 verir ve sitemap dışında kalır', function () {
    config(['morfik.features.appointments' => false, 'morfik.features.membership_page' => false, 'morfik.features.certificates' => false]);

    $this->get('/danismanlik')->assertNotFound();
    $this->get('/uyelik')->assertNotFound();
    $this->get('/sertifika-dogrula')->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('/danismanlik')->assertDontSee('/uyelik');
});

it('yasal metin taslakken uyarı gösterir, yayımlanınca içeriği', function () {
    App\Models\Page::where('slug', 'kvkk')->update(['status' => 'draft']);
    $this->get('/yasal/kvkk')->assertSee('henüz yayımlanmadı');

    App\Models\Page::where('slug', 'kvkk')->update(['status' => 'published', 'body' => '<p>Gerçek metin</p>', 'published_at' => now()]);
    $this->get('/yasal/kvkk')->assertSee('Gerçek metin')->assertDontSee('henüz yayımlanmadı');
});

it('sertifika doğrulama geçerli ve geçersiz kodu ayırt eder', function () {
    $this->get('/sertifika-dogrula?kod=DEMO1234ABCD')->assertSee('Sertifika geçerli')->assertSee('Ayşe Yılmaz');
    $this->get('/sertifika-dogrula?kod=YOKYOK')->assertSee('bulunamadı');
});

it('iletişim formu doğrular, kaydeder, bal tuzağını yok sayar', function () {
    $this->post('/iletisim', [])->assertSessionHasErrors(['name', 'email', 'message', 'kvkk']);

    $valid = ['name' => 'Ali', 'email' => 'ali@example.com', 'message' => 'Merhaba, bilgi almak istiyorum.', 'kvkk' => '1'];
    $this->post('/iletisim', $valid)->assertSessionHas('status');
    expect(ContactMessage::count())->toBe(1);

    $this->post('/iletisim', $valid + ['website' => 'spam'])->assertSessionHas('status');
    expect(ContactMessage::count())->toBe(1);
});

it('bülten kaydı e-postayı tekilleştirir', function () {
    $this->post('/bulten', ['email' => 'A@Example.com'])->assertSessionHas('status');
    $this->post('/bulten', ['email' => 'a@example.com']);

    expect(App\Models\NewsletterSubscriber::count())->toBe(1);
});

it('çerez tercihi çerezi ve onay kayıtlarını yazar; reddedilince analitik yüklenmez', function () {
    App\Models\Setting::create(['group' => 'analytics', 'key' => 'ga4_id', 'value' => 'G-TEST123']);

    $this->get('/')->assertDontSee('googletagmanager', false)->assertSee('Çerez bildirimi');

    $response = $this->postJson('/cerez-tercihi', ['analytics' => false, 'marketing' => false])->assertOk();
    $response->assertCookie('mp_consent', json_encode(['a' => 0, 'm' => 0, 'v' => 1]), false);
    expect(Consent::count())->toBe(2);

    $this->withUnencryptedCookie('mp_consent', json_encode(['a' => 0, 'm' => 0, 'v' => 1]))->get('/')->assertDontSee('googletagmanager', false);
    $this->withUnencryptedCookie('mp_consent', json_encode(['a' => 1, 'm' => 0, 'v' => 1]))->get('/')->assertSee('googletagmanager', false)->assertDontSee('Çerez bildirimi');
});

it('robots ve sitemap ortama göre davranır', function () {
    $this->get('/robots.txt')->assertSee('Disallow: /'); // test ortamı = üretim değil

    App\Models\Page::where('slug', 'kvkk')->update(['status' => 'draft']);
    $this->get('/sitemap.xml')->assertSee('/egitimler/demo-online-kurs')->assertSee('/etkinlikler/demo-atolye')->assertDontSee('/yasal/kvkk')->assertSee('/yasal/gizlilik');
});

it('ana sayfa portal girişi: kapı sahnesi, görselli slaytlar, tek h1, erişilebilir kontroller', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('aria-roledescription="carousel"')->toContain('portal-stage')->toContain('portal-swirl')->toContain('Kapıdan geç')
        ->toContain('Önceki slayt')->toContain('Sonraki slayt')->toContain('/uploads/seed/atolye.jpg');
    expect(substr_count($html, 'aria-roledescription="slide"'))->toBe(4);
    expect(substr_count($html, '<h1'))->toBe(1);
    expect(substr_count($html, 'role="tab"'))->toBe(4);
});

it('portal stilleri hareketi azalt tercihine saygı duyar', function () {
    $css = collect(glob(public_path('build/assets/*.css')))->map(fn ($f) => file_get_contents($f))->implode('');

    expect($css)->toContain('prefers-reduced-motion')->toContain('portal-swirl');
});

it('ana sayfa yeni bölümleri: avantajlar modül anahtarına uyar, kategori ve adımlar görünür', function () {
    $this->get('/')->assertSee('Neden Morfik Portal?')->assertSee('Ömür boyu erişim')->assertSee('Birebir danışmanlık')->assertSee('Kategoriler')->assertSee('Nasıl çalışır?');

    config(['morfik.features.appointments' => false, 'morfik.features.certificates' => false]);
    $this->get('/')->assertDontSee('Birebir danışmanlık')->assertDontSee('Tamamlama sertifikası')->assertSee('Ömür boyu erişim');
});

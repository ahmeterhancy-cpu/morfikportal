<?php

use App\Models\Course;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

/** Sayfadaki erişilebilirlik ihlallerini listeler. */
function a11yViolations(string $html): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
    $xp = new DOMXPath($dom);
    $v = [];

    if ($xp->query('//html[@lang="tr"]')->length !== 1) {
        $v[] = 'html lang="tr" yok';
    }
    foreach ($xp->query('//img[not(@alt)]') as $img) {
        $v[] = 'alt yok: '.$img->getAttribute('src');
    }
    $ids = [];
    foreach ($xp->query('//*[@id]') as $el) {
        $id = $el->getAttribute('id');
        isset($ids[$id]) ? $v[] = "yinelenen id: {$id}" : $ids[$id] = true;
    }
    $labelFor = collect(iterator_to_array($xp->query('//label[@for]')))->map(fn ($l) => $l->getAttribute('for'))->all();
    foreach ($xp->query('//input[not(@type="hidden" or @type="submit" or @type="button")]|//select|//textarea') as $el) {
        $labelled = $el->getAttribute('aria-label') || $el->getAttribute('aria-labelledby')
            || ($el->getAttribute('id') && in_array($el->getAttribute('id'), $labelFor, true))
            || $xp->query('ancestor::label', $el)->length > 0 || $el->getAttribute('title');
        if (! $labelled) {
            $v[] = 'etiketsiz alan: '.$el->getAttribute('name');
        }
    }
    foreach ($xp->query('//a[@href]|//button') as $el) {
        $name = trim($el->textContent) !== '' || $el->getAttribute('aria-label') || $el->getAttribute('title') || $xp->query('.//img[@alt!=""]', $el)->length > 0;
        if (! $name) {
            $v[] = 'adsız '.$el->nodeName.': '.($el->getAttribute('href') ?: $el->getAttribute('class'));
        }
    }

    return $v;
}

it('herkese açık sayfalar erişilebilirlik temel kurallarını sağlar ve tek h1 içerir', function (string $url) {
    $html = $this->get($url)->assertOk()->getContent();

    expect(a11yViolations($html))->toBe([]);
    expect(substr_count($html, '<h1'))->toBe(1, "{$url} tek h1 içermeli");
})->with(['/', '/egitimler', '/egitimler/demo-online-kurs', '/etkinlikler', '/etkinlikler/demo-atolye', '/danismanlik', '/sifa-ve-enerji', '/uyelik', '/magaza', '/hakkimizda', '/sss', '/iletisim', '/sertifika-dogrula', '/giris', '/kayit', '/sifremi-unuttum', '/sepet', '/yasal/kvkk']);

it('panel ve yönetim sayfaları erişilebilirlik temel kurallarını sağlar', function (string $url, string $email) {
    $html = $this->actingAs(User::where('email', $email)->first())->get($url)->assertOk()->getContent();

    expect(a11yViolations($html))->toBe([]);
})->with([
    ['/panel', 'ogrenci@demo.test'], ['/panel/egitimlerim', 'ogrenci@demo.test'], ['/panel/hesabim', 'ogrenci@demo.test'], ['/panel/randevularim', 'ogrenci@demo.test'],
    ['/panel/biletlerim', 'ogrenci@demo.test'], ['/panel/siparislerim', 'ogrenci@demo.test'], ['/panel/sertifikalarim', 'ogrenci@demo.test'], ['/panel/abonelik', 'ogrenci@demo.test'],
    ['/yonetim', 'yonetici@demo.test'], ['/yonetim/kurslar', 'yonetici@demo.test'], ['/yonetim/siparisler', 'yonetici@demo.test'], ['/yonetim/ayarlar', 'yonetici@demo.test'],
    ['/yonetim/danismanlik/musaitlik', 'yonetici@demo.test'], ['/yonetim/kuponlar', 'yonetici@demo.test'], ['/yonetim/site-metinleri', 'yonetici@demo.test'],
]);

it('güvenlik başlıkları ve içerik güvenliği politikası gönderilir', function () {
    $r = $this->get('/');
    $csp = $r->headers->get('Content-Security-Policy');

    expect($csp)->toContain("default-src 'self'")->toContain("object-src 'none'")->toContain("frame-ancestors 'self'")->toContain('youtube-nocookie.com')->toContain("form-action 'self'");
    $r->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    expect($r->headers->get('Permissions-Policy'))->toContain('camera=()');
});

it('CSP ek alan adları (Tiko) yapılandırmadan eklenir ve kapatılabilir', function () {
    config(['morfik.csp.frame_src' => ['https://odeme.tiko.example'], 'morfik.csp.form_action' => ['https://odeme.tiko.example']]);
    expect($this->get('/')->headers->get('Content-Security-Policy'))->toContain("frame-src https://www.youtube-nocookie.com https://player.vimeo.com https://iframe.mediadelivery.net https://odeme.tiko.example")->toContain("form-action 'self' https://odeme.tiko.example");

    config(['morfik.csp.enabled' => false]);
    expect($this->get('/')->headers->has('Content-Security-Policy'))->toBeFalse();
});

it('canlıda HSTS gönderilir', function () {
    $this->app['env'] = 'production';
    $this->get('https://morfikportal.com/', ['HTTPS' => 'on'])->assertHeader('Strict-Transport-Security');
});

it('kayıt ve parola sıfırlama POST uçları IP başına dakikada 6 ile sınırlı', function () {
    foreach (range(1, 6) as $i) {
        $this->post('/sifremi-unuttum', ['email' => "x{$i}@example.com"])->assertStatus(302);
    }
    $this->post('/sifremi-unuttum', ['email' => 'x7@example.com'])->assertStatus(429);
    $this->post('/kayit', [])->assertStatus(429); // aynı sayaç
    $this->get('/kayit')->assertOk(); // sayfa görüntüleme sınırlanmaz
});

it('WhatsApp şablon adları ayarlardan kaydedilir ve doğrulanır', function () {
    $admin = User::where('email', 'yonetici@demo.test')->first();
    $base = ['site' => ['name' => 'M'], 'company' => ['title' => 'M'], 'payment' => ['bank_transfer_expiry_days' => 3], 'appointments' => ['cancel_hours' => 24, 'reminder_hours' => 24, 'link_visible_minutes' => 15, 'min_lead_hours' => 12]];

    $this->actingAs($admin)->put('/yonetim/ayarlar', $base + ['whatsapp' => ['templates' => ['appointment_reminder' => 'randevu_hatirlatma', 'event_reminder' => '']]])->assertSessionHasNoErrors();
    expect(setting('whatsapp.templates'))->toBe(['appointment_reminder' => 'randevu_hatirlatma']);

    $this->put('/yonetim/ayarlar', $base + ['whatsapp' => ['templates' => ['appointment_reminder' => 'Büyük Harf!']]])->assertSessionHasErrors('whatsapp.templates.appointment_reminder');
});

it('herkese açık sayfalar makul sayıda sorgu çalıştırır (N+1 bütçesi)', function (string $url, int $budget) {
    DB::enableQueryLog();
    $this->get($url)->assertOk();
    $count = count(DB::getQueryLog());

    expect($count)->toBeLessThanOrEqual($budget, "{$url}: {$count} sorgu");
})->with([['/', 36], ['/egitimler', 20], ['/egitimler/demo-online-kurs', 25], ['/etkinlikler', 20], ['/etkinlikler/demo-atolye', 25], ['/sss', 15]]);

it('sayfa başlığı ve açıklaması sayfaya özgü (SEO)', function () {
    $html = $this->get('/egitimler/demo-online-kurs')->getContent();

    expect($html)->toContain('<title>Demo Online Kurs · Morfik Portal</title>')->toContain('<link rel="canonical" href="'.url('/egitimler/demo-online-kurs').'">')->toContain('property="og:title"')->toContain('name="description"');
});

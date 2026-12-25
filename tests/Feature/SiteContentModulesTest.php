<?php

use App\Models\Announcement;
use App\Models\Consent;
use App\Models\Faq;
use App\Models\HomeBlock;
use App\Models\LegalVersion;
use App\Models\NotificationTemplate;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Notifications\Transactional;
use App\Services\Notifications\TemplateCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->assistant = User::where('email', 'asistan@demo.test')->first();
    Storage::fake('public_uploads');
});

it('içerik yönetim ekranları yalnız yöneticiye açılır', function (string $url) {
    $this->actingAs($this->assistant)->get($url)->assertForbidden();
    $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('Site içeriği', false);
})->with(['/yonetim/ana-sayfa', '/yonetim/duyurular', '/yonetim/sss', '/yonetim/blog', '/yonetim/blog/yeni', '/yonetim/blog-kategorileri', '/yonetim/sayfalar', '/yonetim/sayfalar/yeni', '/yonetim/bildirim-sablonlari', '/yonetim/bildirim-sablonlari/order_paid']);

it('hero slaytları: ekle (görsel), zamanla, kapat, sırala, sil; sitede yalnız geçerli slaytlar', function () {
    $this->travelTo(now()->setDate(2026, 12, 28)->setTime(12, 0));
    $this->actingAs($this->admin);
    $hero = HomeBlock::where('type', 'hero')->first();
    $hero->update(['title' => 'Hero', 'settings' => ['slides' => []]]);

    $this->post('/yonetim/ana-sayfa-slaytlar', ['title' => 'Kış atölyesi', 'cta_label' => 'İncele', 'cta_url' => '/etkinlikler', 'image' => UploadedFile::fake()->image('a.jpg', 1200, 600), 'active' => '1'])->assertSessionHasNoErrors();
    $this->post('/yonetim/ana-sayfa-slaytlar', ['title' => 'Bahar kampanyası', 'starts_at' => '2027-03-01T00:00', 'active' => '1'])->assertSessionHasNoErrors();
    $this->post('/yonetim/ana-sayfa-slaytlar', ['title' => 'Kötü bağlantı', 'cta_url' => 'javascript:alert(1)'])->assertSessionHasErrors('cta_url');
    $this->post('/yonetim/ana-sayfa-slaytlar', ['title' => 'Ters tarih', 'starts_at' => '2027-03-01T00:00', 'ends_at' => '2027-02-01T00:00'])->assertSessionHasErrors('ends_at');

    $slides = $hero->fresh()->settings['slides'];
    expect($slides)->toHaveCount(2)->and($slides[0]['image'])->toStartWith('slides/')->and($slides[0]['id'])->not->toBeEmpty();
    Storage::disk('public_uploads')->assertExists($slides[0]['image']);

    $this->get('/')->assertSee('Kış atölyesi')->assertDontSee('Bahar kampanyası');

    // Planlı slayt tarihi gelince görünür
    $this->travelTo(now()->setDate(2027, 3, 2));
    $this->get('/')->assertSee('Bahar kampanyası');

    // Kapat, yukarı taşı, sil
    $this->put('/yonetim/ana-sayfa-slaytlar/'.$slides[0]['id'], ['title' => 'Kış atölyesi', 'active' => '0'])->assertSessionHasNoErrors();
    $this->get('/')->assertDontSee('Kış atölyesi');
    $this->post('/yonetim/ana-sayfa-slaytlar/'.$slides[1]['id'].'/tasi', ['yon' => 'yukari']);
    expect($hero->fresh()->settings['slides'][0]['title'])->toBe('Bahar kampanyası');
    $this->delete('/yonetim/ana-sayfa-slaytlar/'.$slides[0]['id'])->assertSessionHasNoErrors();
    expect($hero->fresh()->settings['slides'])->toHaveCount(1);
    Storage::disk('public_uploads')->assertMissing($slides[0]['image']);

    $this->put('/yonetim/ana-sayfa-slaytlar/ayarlar', ['interval' => 0])->assertSessionHasNoErrors();
    expect($hero->fresh()->settings['interval'])->toBe(0);
    $this->put('/yonetim/ana-sayfa-slaytlar/yok', ['title' => 'x'])->assertNotFound();
});

it('ana sayfa blokları: yapılandırılmış alanlar (kartlar, adet, metin) JSON yazmadan kaydedilir', function () {
    $this->actingAs($this->admin);
    $features = HomeBlock::where('type', 'features')->first();
    $this->put('/yonetim/ana-sayfa/'.$features->id, ['title' => 'Neden biz?', 'is_active' => '1', 'items_present' => '1', 'items' => [
        ['icon' => 'leaf', 'title' => 'Doğal', 'text' => 'Bütünsel yaklaşım'],
        ['icon' => 'book', 'title' => '', 'text' => 'boş başlık atılır'],
        ['icon' => 'award', 'title' => 'Sertifika', 'feature' => 'certificates'],
    ]])->assertSessionHasNoErrors();
    expect($features->fresh()->settings['items'])->toHaveCount(2)->and($features->fresh()->settings['items'][1]['feature'])->toBe('certificates');
    $this->get('/')->assertSee('Neden biz?')->assertSee('Bütünsel yaklaşım');

    $this->put('/yonetim/ana-sayfa/'.$features->id, ['title' => 'Neden biz?', 'is_active' => '1', 'items' => [['icon' => 'kotu', 'title' => 'x']]])->assertSessionHasErrors('items.0.icon');

    $courses = HomeBlock::where('type', 'featured_courses')->first();
    $this->put('/yonetim/ana-sayfa/'.$courses->id, ['title' => $courses->title, 'is_active' => '1', 'limit' => 3])->assertSessionHasNoErrors();
    expect($courses->fresh()->settings['limit'])->toBe(3);

    $this->get('/yonetim/ana-sayfa?blok='.$features->id)->assertOk()->assertSee('Madde ekle');
});

it('duyurular: üst şerit tüm sayfalarda, pencere yalnız ana sayfada; tarih aralığı ve kapalı duyuru gizli', function () {
    $this->travelTo(now()->setDate(2026, 12, 28)->setTime(12, 0));
    $this->actingAs($this->admin);
    $this->post('/yonetim/duyurular', ['title' => 'Yılbaşı indirimi', 'body' => 'Tüm eğitimlerde', 'link_url' => '/egitimler', 'placement' => 'bar', 'tone' => 'accent', 'is_active' => '1'])->assertSessionHasNoErrors();
    $this->post('/yonetim/duyurular', ['title' => 'Yeni atölye açıldı', 'placement' => 'popup', 'tone' => 'brand', 'is_active' => '1', 'image' => UploadedFile::fake()->image('p.jpg')])->assertSessionHasNoErrors();
    $this->post('/yonetim/duyurular', ['title' => 'Gelecek duyuru', 'placement' => 'bar', 'tone' => 'brand', 'is_active' => '1', 'starts_at' => '2027-01-10T00:00'])->assertSessionHasNoErrors();
    $this->post('/yonetim/duyurular', ['title' => 'x', 'placement' => 'yan', 'tone' => 'mor'])->assertSessionHasErrors(['placement', 'tone']);
    $this->post('/yonetim/duyurular', ['title' => 'x', 'placement' => 'bar', 'tone' => 'brand', 'link_url' => 'javascript:alert(1)'])->assertSessionHasErrors('link_url');
    auth()->logout();

    $this->get('/')->assertSee('Yılbaşı indirimi')->assertSee('Yeni atölye açıldı')->assertDontSee('Gelecek duyuru');
    $this->get('/egitimler')->assertSee('Yılbaşı indirimi')->assertDontSee('Yeni atölye açıldı');

    Announcement::where('title', 'Yılbaşı indirimi')->update(['is_active' => false]);
    $this->travelTo(now()->setDate(2027, 1, 11));
    $this->get('/sss')->assertDontSee('Yılbaşı indirimi')->assertSee('Gelecek duyuru');

    $a = Announcement::where('title', 'Gelecek duyuru')->first();
    $this->actingAs($this->admin)->put('/yonetim/duyurular/'.$a->id, ['title' => 'Gelecek duyuru', 'placement' => 'bar', 'tone' => 'warning', 'ends_at' => '2027-01-12T00:00', 'is_active' => '1'])->assertSessionHasNoErrors();
    $this->travelTo(now()->setDate(2027, 1, 13));
    $this->get('/sss')->assertDontSee('Gelecek duyuru');
    $this->delete('/yonetim/duyurular/'.$a->id);
    expect(Announcement::count())->toBe(2);
});

it('SSS: ekle, kategori, sırala, gizle; kurs sayfasında kursun kendi SSS\'si yoksa işaretli genel sorular', function () {
    $this->actingAs($this->admin);
    Faq::query()->delete();
    $this->post('/yonetim/sss', ['question' => 'İade var mı?', 'answer' => 'Koşullara bakın.', 'category' => 'Ödeme', 'is_published' => '1', 'show_on_courses' => '1'])->assertSessionHasNoErrors();
    $this->post('/yonetim/sss', ['question' => 'Sertifika veriliyor mu?', 'answer' => 'Evet.', 'is_published' => '1', 'show_on_courses' => '0'])->assertSessionHasNoErrors();
    $this->post('/yonetim/sss', ['question' => '', 'answer' => ''])->assertSessionHasErrors(['question', 'answer']);
    [$a, $b] = Faq::orderBy('sort_order')->get()->all();

    $this->get('/sss')->assertSee('İade var mı?')->assertSee('Ödeme')->assertSee('Sertifika veriliyor mu?');
    $this->post('/yonetim/sss/'.$b->id.'/tasi', ['yon' => 'yukari']);
    expect(Faq::orderBy('sort_order')->first()->id)->toBe($b->id);

    $course = App\Models\Course::where('slug', 'demo-online-kurs')->first();
    $course->update(['faq' => null]);
    $this->get('/egitimler/demo-online-kurs')->assertSee('İade var mı?')->assertDontSee('Sertifika veriliyor mu?');
    $course->update(['faq' => [['q' => 'Kursa özel soru', 'a' => 'Yanıt']]]);
    $this->get('/egitimler/demo-online-kurs')->assertSee('Kursa özel soru')->assertDontSee('İade var mı?');

    $this->put('/yonetim/sss/'.$a->id, ['question' => 'İade var mı?', 'answer' => 'Koşullara bakın.', 'is_published' => '0'])->assertSessionHasNoErrors();
    $this->get('/sss')->assertDontSee('İade var mı?');
    $this->delete('/yonetim/sss/'.$b->id);
    expect(Faq::count())->toBe(1);
});

it('blog: kategori, kapak, taslak/planlı/yayında, önizleme, sitemap ve RSS; modül kapanınca 404', function () {
    $this->travelTo(now()->setDate(2026, 12, 28)->setTime(12, 0));
    $this->actingAs($this->admin);
    $this->post('/yonetim/blog-kategorileri', ['name' => 'Farkındalık Çalışmaları'])->assertSessionHasNoErrors();
    $cat = PostCategory::first();
    expect($cat->slug)->toBe('farkindalik-calismalari');

    $this->post('/yonetim/blog', ['title' => 'Nefes ve Şimdi', 'post_category_id' => $cat->id, 'excerpt' => 'Kısa özet', 'body' => '<p>Gövde metni</p><script>x</script>', 'status' => 'published', 'cover' => UploadedFile::fake()->image('c.jpg', 1600, 900), 'seo_title' => 'Nefes SEO'])->assertSessionHasNoErrors();
    $this->post('/yonetim/blog', ['title' => 'Planlı yazı', 'body' => '<p>Gelecek</p>', 'status' => 'published', 'published_at' => '2027-01-05T09:00'])->assertSessionHasNoErrors();
    $this->post('/yonetim/blog', ['title' => 'Taslak yazı', 'status' => 'draft'])->assertSessionHasNoErrors();
    $this->post('/yonetim/blog', ['title' => 'Boş yayın', 'status' => 'published', 'body' => ''])->assertSessionHasErrors('body');
    $this->post('/yonetim/blog', ['title' => 'Kötü adres', 'slug' => 'Büyük Harf', 'status' => 'draft'])->assertSessionHasErrors('slug');

    $post = Post::where('title', 'Nefes ve Şimdi')->first();
    expect($post->slug)->toBe('nefes-ve-simdi')->and($post->body)->not->toContain('script')->and($post->author_id)->toBe($this->admin->id)->and($post->cover_path)->toStartWith('posts/');

    $this->get('/yonetim/blog?durum=scheduled')->assertSee('Planlı yazı')->assertDontSee('Nefes ve Şimdi');
    $this->get('/blog/taslak-yazi')->assertOk()->assertSee('Taslak önizleme');   // yönetici önizler
    auth()->logout();

    $this->get('/blog')->assertOk()->assertSee('Nefes ve Şimdi')->assertDontSee('Planlı yazı')->assertDontSee('Taslak yazı')->assertSee('Farkındalık Çalışmaları');
    $this->get('/blog/kategori/farkindalik-calismalari')->assertOk()->assertSee('Nefes ve Şimdi');
    $this->get('/blog?q=Nefes')->assertSee('Nefes ve Şimdi');
    $html = $this->get('/blog/nefes-ve-simdi')->assertOk()->assertSee('Gövde metni')->getContent();
    expect($html)->toContain('<title>Nefes SEO · ')->toContain('"@type":"BlogPosting"');
    $this->get('/blog/planli-yazi')->assertNotFound();
    $this->get('/blog/taslak-yazi')->assertNotFound();
    $this->get('/blog/kategori/yok')->assertNotFound();

    $this->get('/blog/rss.xml')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->assertSee('Nefes ve Şimdi')->assertDontSee('Planlı yazı');
    $this->get('/sitemap.xml')->assertSee(url('/blog/nefes-ve-simdi'))->assertSee(url('/blog/kategori/farkindalik-calismalari'))->assertDontSee('planli-yazi');
    $this->get('/')->assertSee(url('/blog'), false); // alt bilgide Blog bağlantısı

    // Planlı yazı tarihi gelince yayında
    $this->travelTo(now()->setDate(2027, 1, 6));
    $this->get('/blog/planli-yazi')->assertOk();

    // Kategori silinince yazı kategorisiz kalır
    $this->actingAs($this->admin)->delete('/yonetim/blog-kategorileri/'.$cat->id);
    expect($post->fresh()->post_category_id)->toBeNull();

    // Modül kapalı: site ve yönetim 404, alt bilgi bağlantısı ve sitemap girdisi yok
    app(App\Support\Settings::class)->set('features.blog', false);
    $this->get('/yonetim/blog')->assertNotFound();
    auth()->logout();
    $this->get('/blog')->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('/blog');
});

it('sayfalar: yeni serbest sayfa (SEO, alt bilgi), /sayfa adresi, taslak 404, silme; sistem sayfası silinmez', function () {
    $this->actingAs($this->admin);
    $this->post('/yonetim/sayfalar', ['title' => 'Çalışma İlkelerimiz', 'body' => '<p>İlkeler</p>', 'status' => 'published', 'meta_title' => 'İlkeler SEO', 'meta_description' => 'Açıklama', 'show_in_footer' => '1'])->assertSessionHasNoErrors();
    $page = Page::where('slug', 'calisma-ilkelerimiz')->firstOrFail();
    expect($page->kind)->toBe('page')->and($page->show_in_footer)->toBeTrue();
    $this->post('/yonetim/sayfalar', ['title' => 'Aynı ad', 'slug' => 'calisma-ilkelerimiz', 'status' => 'draft'])->assertSessionHasErrors('slug');

    auth()->logout();
    $html = $this->get('/sayfa/calisma-ilkelerimiz')->assertOk()->assertSee('İlkeler')->getContent();
    expect($html)->toContain('<title>İlkeler SEO · ')->toContain('content="Açıklama"');
    $this->get('/')->assertSee(url('/sayfa/calisma-ilkelerimiz'), false);
    $this->get('/sitemap.xml')->assertSee(url('/sayfa/calisma-ilkelerimiz'));
    $this->get('/sayfa/hakkimizda')->assertRedirect('/hakkimizda');

    $this->actingAs($this->admin)->put('/yonetim/sayfalar/'.$page->id, ['title' => 'Çalışma İlkelerimiz', 'slug' => 'ilkeler', 'body' => '<p>İlkeler</p>', 'status' => 'draft'])->assertSessionHasNoErrors();
    expect($page->fresh()->slug)->toBe('ilkeler');
    $this->get('/sayfa/ilkeler')->assertNotFound();

    $kvkk = Page::where('slug', 'kvkk')->first();
    $this->put('/yonetim/sayfalar/'.$kvkk->id, ['title' => $kvkk->title, 'slug' => 'baska', 'body' => '<p>x</p>', 'status' => 'draft'])->assertSessionHasErrors('slug');
    $this->delete('/yonetim/sayfalar/'.$kvkk->id)->assertSessionHas('error');
    $this->delete('/yonetim/sayfalar/'.$page->id)->assertRedirect('/yonetim/sayfalar');
    expect(Page::where('slug', 'ilkeler')->exists())->toBeFalse()->and(Page::where('slug', 'kvkk')->exists())->toBeTrue();
});

it('yasal metinler: her yayımlanan sürüm arşivlenir, not ve onay sayısı görünür, eski sürüm okunur', function () {
    $this->actingAs($this->admin);
    Page::where('kind', 'legal')->update(['status' => 'draft', 'version' => 1]);
    LegalVersion::query()->delete();
    $kvkk = Page::where('slug', 'kvkk')->first();

    $this->put('/yonetim/sayfalar/'.$kvkk->id, ['title' => $kvkk->title, 'body' => '<p>İlk metin</p>', 'status' => 'published', 'note' => 'İlk yayın'])->assertSessionHasNoErrors();
    expect($kvkk->fresh()->version)->toBe(1)->and(LegalVersion::where('page_id', $kvkk->id)->count())->toBe(1);
    Consent::create(['type' => 'kvkk', 'granted' => true, 'version' => '1']);

    $this->put('/yonetim/sayfalar/'.$kvkk->id, ['title' => $kvkk->title, 'body' => '<p>İkinci metin</p>', 'status' => 'published', 'note' => 'Saklama süresi eklendi'])->assertSessionHasNoErrors();
    expect($kvkk->fresh()->version)->toBe(2)->and(LegalVersion::where('page_id', $kvkk->id)->pluck('version')->sort()->values()->all())->toBe([1, 2]);

    // Aynı metinle kaydetmek sürüm artırmaz
    $this->put('/yonetim/sayfalar/'.$kvkk->id, ['title' => $kvkk->title, 'body' => '<p>İkinci metin</p>', 'status' => 'published']);
    expect($kvkk->fresh()->version)->toBe(2);

    $this->get('/yonetim/sayfalar/'.$kvkk->id)->assertOk()->assertSee('Sürüm arşivi')->assertSee('Saklama süresi eklendi')->assertSee('1 kayıt onayı');
    $this->get('/yonetim/sayfalar/'.$kvkk->id.'/surum/1')->assertOk()->assertSee('İlk metin');
    $this->get('/yonetim/sayfalar/'.$kvkk->id.'/surum/9')->assertNotFound();
    $this->get('/yasal/kvkk')->assertSee('İkinci metin')->assertDontSee('İlk metin');
});

it('bildirim şablonları: yer tutucu denetimi, düzenlenen metin e-postada kullanılır, kapalı/silinen şablonda varsayılan', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/bildirim-sablonlari')->assertOk()->assertSee('Ödeme alındı');
    $this->get('/yonetim/bildirim-sablonlari/yok_boyle')->assertNotFound();

    $this->put('/yonetim/bildirim-sablonlari/order_paid', ['subject' => 'Teşekkürler {ad} — {siparis_no}', 'body' => "Sipariş {bilinmeyen}", 'is_active' => '1'])->assertSessionHasErrors('body');
    $this->put('/yonetim/bildirim-sablonlari/order_paid', ['subject' => 'Teşekkürler {ad} — {siparis_no}', 'body' => "Siparişiniz hazır: {urunler}\n\nToplam {toplam}", 'action_label' => 'Hemen başla', 'is_active' => '1'])->assertSessionHasNoErrors();

    $user = User::where('email', 'ogrenci@demo.test')->first();
    $n = new Transactional('order_paid', 'Varsayılan konu', ['Varsayılan satır'], ['Panelime git', url('/panel')], null, ['siparis_no' => 'MP-2000', 'toplam' => '₺100', 'urunler' => 'Demo Kurs']);
    $mail = $n->toMail($user);
    expect($mail->subject)->toBe('Teşekkürler '.$user->name.' — MP-2000')
        ->and($mail->introLines)->toBe(['Siparişiniz hazır: Demo Kurs', 'Toplam ₺100'])
        ->and($mail->actionText)->toBe('Hemen başla')->and($mail->actionUrl)->toBe(url('/panel'));

    NotificationTemplate::where('key', 'order_paid')->update(['is_active' => false]);
    expect($n->toMail($user)->subject)->toBe('Varsayılan konu');

    $this->delete('/yonetim/bildirim-sablonlari/order_paid')->assertRedirect();
    expect(NotificationTemplate::count())->toBe(0);

    // Katalogdaki her şablonun varsayılan metni yalnız kendi yer tutucularını kullanır
    foreach (TemplateCatalog::all() as $key => $def) {
        expect(TemplateCatalog::unknownPlaceholders($key, $def['subject'].$def['body'].($def['action'] ?? '')))->toBe([], $key);
    }
    $this->actingAs($this->assistant)->put('/yonetim/bildirim-sablonlari/order_paid', ['subject' => 'x', 'body' => 'y'])->assertForbidden();
});

it('Notifier şablon değişkenlerini iletir (sipariş ödendi)', function () {
    Illuminate\Support\Facades\Notification::fake();
    $order = App\Models\Order::with('items')->where('status', 'paid')->first();
    app(App\Services\Messaging\Notifier::class)->orderPaid($order);
    Illuminate\Support\Facades\Notification::assertSentTo($order->user, Transactional::class, fn ($n) => $n->vars['siparis_no'] === $order->number && $n->vars['urunler'] !== '');
});

it('ayarlar: alt bilgi metni, varsayılan açıklama, yönetim bildirim e-postası, blog anahtarı, entegrasyon durumu', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/ayarlar')->assertOk()->assertSee('Entegrasyonlar')->assertSee('MAIL_MAILER=', false)->assertSee('E-posta şablonlarını düzenle');
    $payload = ['site' => ['name' => 'Morfik Portal', 'footer_text' => 'Kendine yeni bir kapı aç — Lefkoşa', 'meta_description' => 'Varsayılan site açıklaması'], 'company' => ['title' => 'Morfik Portal'],
        'payment' => ['bank_transfer_expiry_days' => 3], 'appointments' => ['cancel_hours' => 24, 'reminder_hours' => 24, 'link_visible_minutes' => 15, 'min_lead_hours' => 12],
        'notifications' => ['admin_email' => 'bildirim@morfikportal.test'], 'features_blog' => '0'];
    $this->put('/yonetim/ayarlar', $payload)->assertSessionHasNoErrors();
    expect(setting('notifications.admin_email'))->toBe('bildirim@morfikportal.test')->and(feature('blog'))->toBeFalse();
    $this->put('/yonetim/ayarlar', ['notifications' => ['admin_email' => 'gecersiz']] + $payload)->assertSessionHasErrors('notifications.admin_email');

    auth()->logout();
    $this->get('/hakkimizda')->assertSee('Kendine yeni bir kapı aç — Lefkoşa');
    $this->get('/sss')->assertSee('Varsayılan site açıklaması', false);
});

it('site metinleri: yalnız değiştirilenler süzgeci ve yer tutucu denetimi', function () {
    $this->actingAs($this->admin);
    $this->post('/yonetim/site-metinleri', ['key' => 'Gönder', 'value' => 'Yolla'])->assertSessionHas('status');
    $this->get('/yonetim/site-metinleri?degisen=1')->assertOk()->assertSee('Yolla')->assertSee('Varsayılana dön');

    $key = collect(App\Services\Texts\TextIndex::load())->pluck('key')->first(fn ($k) => preg_match('/:[a-z_]+/', $k));
    if ($key) {
        $this->post('/yonetim/site-metinleri', ['key' => $key, 'value' => 'yer tutucusuz metin'])->assertSessionHasErrors('value');
    }
});

it('yorumlar: yalnız onaylı ve "ana sayfada göster" işaretli yorumlar ana sayfa bloğunda', function () {
    $review = App\Models\Review::where('status', 'approved')->whereNotNull('body')->first();
    $review->update(['body' => 'Ana sayfa için harika yorum']);
    $reviewsBlock = HomeBlock::where('type', 'reviews')->first();
    $reviewsBlock->update(['is_active' => true]);
    $this->get('/')->assertDontSee('Ana sayfa için harika yorum');

    $this->actingAs($this->assistant)->put('/yonetim/yorumlar/'.$review->id.'/ana-sayfa', ['show_on_home' => 1])->assertForbidden();
    $this->actingAs($this->admin)->put('/yonetim/yorumlar/'.$review->id.'/ana-sayfa', ['show_on_home' => 1])->assertSessionHasNoErrors();
    $this->get('/yonetim/yorumlar?durum=approved')->assertSee('Ana sayfada ✓');
    auth()->logout();
    $this->get('/')->assertSee('Ana sayfa için harika yorum');

    $review->update(['status' => 'rejected']);
    $this->get('/')->assertDontSee('Ana sayfa için harika yorum');
    $this->actingAs($this->admin)->put('/yonetim/yorumlar/'.$review->id.'/ana-sayfa', ['show_on_home' => 1])->assertSessionHasErrors('show_on_home');
});

it('ana sayfadaki yorum bloğu, kursu silinmiş yorum yüzünden hata vermez', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $review = \App\Models\Review::query()->first() ?? \App\Models\Review::factory()->create();
    $review->update(['status' => \App\Enums\ReviewStatus::Approved, 'show_on_home' => true]);
    \App\Models\Course::whereKey($review->course_id)->first()?->delete();
    \App\Models\HomeBlock::where('type', 'reviews')->update(['is_active' => true]);

    $this->get('/')->assertOk();
});

it('planlı blog yazısı "Şimdi yayınla" ile hemen yayına girer; formda site saati görünür', function () {
    $this->travelTo('2026-12-24 18:50');
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $admin = \App\Models\User::where('email', 'yonetici@demo.test')->first();
    $post = \App\Models\Post::create(['title' => 'Planlı yazı', 'slug' => 'planli-yazi', 'body' => '<p>Metin</p>', 'status' => 'published', 'published_at' => now()->addHour()]);

    $this->get('/blog/planli-yazi')->assertNotFound();
    $this->actingAs($admin)->get('/yonetim/blog/'.$post->id.'/duzenle')->assertOk()->assertSee('Site saati: 24.12.2026 18:50')->assertSee('Şimdi yayınla');
    $this->actingAs($admin)->post('/yonetim/blog/'.$post->id.'/simdi-yayinla')->assertRedirect();
    auth()->logout();
    $this->get('/blog/planli-yazi')->assertOk()->assertSee('Planlı yazı');
});

it('ana sayfa danışmanlık bloğu satıştaki paketleri gösterir; adet yönetimden ayarlanır', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $admin = \App\Models\User::where('email', 'yonetici@demo.test')->first();
    $block = \App\Models\HomeBlock::where('type', 'consulting')->firstOrFail();
    $block->update(['is_active' => true]);
    $active = \App\Models\ConsultingPackage::where('is_active', true)->orderBy('sort_order')->orderBy('price')->get();
    expect($active)->not->toBeEmpty();

    $this->get('/')->assertOk()->assertSee($active->first()->title)->assertSee('Tüm paketler');

    $this->actingAs($admin)->put(route('admin.home-blocks.update', $block), ['is_active' => 1, 'title' => $block->title, 'text' => 'Tanıtım', 'limit' => 1])->assertRedirect();
    expect($block->fresh()->settings['limit'])->toBe(1);
    auth()->logout();
    if ($active->count() > 1) {
        $this->get('/')->assertOk()->assertSee($active->first()->title)->assertDontSee($active->get(1)->title);
    }
});

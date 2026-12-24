<?php

use App\Actions\Checkout\CompleteOrder;
use App\Enums\CourseFormat;
use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Cart;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Calendar\CalendarFeed;
use App\Services\Courses\HtmlSanitizer;
use App\Services\Learning\CourseAccess;
use App\Support\Navigation;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-24 10:00:00', 'Asia/Famagusta'));
    $this->seed(ProductionSeeder::class);
    App\Models\Page::where('kind', 'legal')->update(['status' => 'published', 'published_at' => now()]);
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->teacher = User::factory()->create()->assignRole('egitmen');
    $this->otherTeacher = User::factory()->create()->assignRole('egitmen');
    $this->assistant = User::factory()->create()->assignRole('asistan');
    $this->student = User::factory()->create()->assignRole('ogrenci');
});

function cbBasics(array $over = []): array
{
    return $over + ['kind' => 'online', 'title' => 'Oluşturucu Kursu', 'summary' => 'Kısa özet'];
}

function cbStep(Course $course, string $step): string
{
    return "/yonetim/kurs-olusturucu/{$course->id}/{$step}";
}

it('yeni kurs ve düzenleme ekranı Kurs Oluşturucu ile açılır', function () {
    $this->actingAs($this->admin);

    $this->get('/yonetim/kurslar/yeni')->assertOk()
        ->assertSee('Kurs Oluşturucu')->assertSee('Temel Bilgiler')->assertSee('Müfredat')->assertSee('Fiyat &amp; Erişim', false)
        ->assertSee('Hibrit')->assertSee('Atölye / Kamp')->assertSee('Danışmanlık')->assertSee('Sonraki adım');
    $this->get('/yonetim/etkinlikler/yeni')->assertOk()->assertSee('Kurs Oluşturucu');

    $course = Course::factory()->create(['title' => 'Düzenlenecek']);
    foreach (['temel', 'mufredat', 'fiyat', 'sertifika', 'yayin'] as $step) {
        $this->get('/yonetim/kurslar/'.$course->id.'?adim='.$step)->assertOk()->assertSee('Düzenlenecek');
    }
    $this->get('/yonetim/kurslar/'.$course->id.'?adim=yayin')->assertSee('Google önizlemesi')->assertSee('SEO başlığı');
});

it('1. adım taslak oluşturur ve sonraki adıma geçer; hatada aynı adımda kalır', function () {
    $this->actingAs($this->admin);

    $res = $this->post('/yonetim/kurs-olusturucu', cbBasics(['intent' => 'next', 'description' => '<p>Merhaba</p>']));
    $course = Course::firstWhere('title', 'Oluşturucu Kursu');
    $res->assertRedirect('/yonetim/kurslar/'.$course->id.'?adim=mufredat');
    expect($course->status)->toBe(CourseStatus::Draft)->and($course->type)->toBe(CourseType::Online)
        ->and($course->slug)->toBe('olusturucu-kursu')->and($course->price)->toBe(0)->and($course->is_free)->toBeFalse();

    $before = Course::count();
    $this->from('/yonetim/kurslar/yeni')->post('/yonetim/kurs-olusturucu', cbBasics(['title' => '', 'intent' => 'next']))
        ->assertRedirect('/yonetim/kurslar/yeni')->assertSessionHasErrors('title');
    expect(Course::count())->toBe($before);
});

it('adım kaydı yalnız o adımı doğrular; adımlar arası geçiş kaydedip yönlendirir', function () {
    $course = Course::factory()->draft()->create(['price' => 0]);
    $this->actingAs($this->admin);
    $edit = '/yonetim/kurslar/'.$course->id;

    $this->from($edit.'?adim=fiyat')->put(cbStep($course, 'fiyat'), ['pricing' => 'paid', 'price' => '1.250,50', 'compare_price' => '1.000', 'intent' => 'save'])
        ->assertRedirect($edit.'?adim=fiyat')->assertSessionHasErrors('compare_price')->assertSessionDoesntHaveErrors('title');

    $this->put(cbStep($course, 'fiyat'), ['pricing' => 'paid', 'price' => '1.250,50', 'compare_price' => '1.500', 'access_months' => '6', 'intent' => 'next'])
        ->assertRedirect($edit.'?adim=sertifika')->assertSessionHasNoErrors();
    $course->refresh();
    expect($course->price)->toBe(125050)->and($course->compare_price)->toBe(150000)->and($course->access_months)->toBe(6)->and($course->is_free)->toBeFalse();

    $this->put(cbStep($course, 'sertifika'), ['certificate_enabled' => '0', 'intent' => 'prev'])->assertRedirect($edit.'?adim=fiyat');
    expect($course->fresh()->certificate_enabled)->toBeFalse();
    $this->put(cbStep($course, 'mufredat'), ['goto' => 'yayin'])->assertRedirect($edit.'?adim=yayin');

    // Sertifika modülü kapalıysa adım yok: fiyattan sonra yayın gelir, sertifika adresi 404
    config(['morfik.features.certificates' => false]);
    $this->put(cbStep($course, 'fiyat'), ['pricing' => 'paid', 'price' => '100', 'intent' => 'next'])->assertRedirect($edit.'?adim=yayin');
    $this->put(cbStep($course, 'sertifika'), ['certificate_enabled' => '1'])->assertNotFound();
});

it('yayınla: tüm adımlar kayıtlı veriden denetlenir, ilk eksik adıma gidilir', function () {
    $this->actingAs($this->admin);
    $this->post('/yonetim/kurs-olusturucu', cbBasics(['intent' => 'publish']))
        ->assertSessionHas('publish_error')->assertSessionHasErrors('curriculum');
    $course = Course::firstWhere('title', 'Oluşturucu Kursu');
    expect($course->status)->toBe(CourseStatus::Draft);
    $edit = '/yonetim/kurslar/'.$course->id;

    Lesson::factory()->create(['course_id' => $course->id]);
    // Ücretli ama fiyat girilmemiş: fiyat adımına gider
    $this->put(cbStep($course, 'temel'), cbBasics(['intent' => 'publish']))->assertRedirect($edit.'?adim=fiyat')->assertSessionHasErrors('price');
    expect($course->fresh()->status)->toBe(CourseStatus::Draft);

    // Fiyat adımında yayınla: fiyat zorunlu olur
    $this->put(cbStep($course, 'fiyat'), ['pricing' => 'paid', 'price' => '', 'intent' => 'publish'])->assertSessionHasErrors('price');
    $this->put(cbStep($course, 'fiyat'), ['pricing' => 'paid', 'price' => '750', 'intent' => 'publish'])->assertRedirect($edit.'?adim=fiyat')->assertSessionHas('status', 'Yayınlandı.');
    $course->refresh();
    expect($course->status)->toBe(CourseStatus::Published)->and($course->published_at)->not->toBeNull();

    auth()->logout();
    $this->get('/egitimler/olusturucu-kursu')->assertOk()->assertSee('₺750');

    // Taslağa al
    $this->actingAs($this->admin)->put(cbStep($course, 'temel'), cbBasics(['intent' => 'unpublish']));
    expect($course->fresh()->status)->toBe(CourseStatus::Draft);
});

it('5. adım: SEO, ileri tarihli yayın, öne çıkarma ve sıralama; "Yayında" seçimi yayın denetiminden geçer', function () {
    $course = Course::factory()->draft()->create(['price' => 900_00]);
    $this->actingAs($this->admin);
    $edit = '/yonetim/kurslar/'.$course->id;

    // Ders yok: yayın reddedilir, müfredat adımına gidilir
    $this->put(cbStep($course, 'yayin'), ['seo_title' => 'SEO Başlık', 'seo_description' => 'Açıklama', 'status' => 'published', 'is_featured' => '1', 'sort_order' => '5'])
        ->assertRedirect($edit.'?adim=mufredat');
    $course->refresh();
    expect($course->status)->toBe(CourseStatus::Draft)->and($course->seo_title)->toBe('SEO Başlık')->and($course->is_featured)->toBeTrue()->and($course->sort_order)->toBe(5);

    Lesson::factory()->create(['course_id' => $course->id]);
    $this->put(cbStep($course, 'yayin'), ['seo_title' => 'SEO Başlık', 'status' => 'published', 'published_at' => '2026-12-30T09:00'])->assertSessionHasNoErrors();
    $course->refresh();
    expect($course->status)->toBe(CourseStatus::Published)->and($course->isScheduled())->toBeTrue()
        ->and($course->published_at->format('Y-m-d H:i'))->toBe('2026-12-30 09:00');
    $this->put(cbStep($course, 'yayin'), ['seo_title' => str_repeat('a', 201)])->assertSessionHasErrors('seo_title');
});

it('kalıcı bağlantı benzersizdir; öneri uç noktası boş adresi bildirir', function () {
    Course::factory()->create(['title' => 'Aynı Başlık', 'slug' => 'ayni-baslik']);
    $this->actingAs($this->admin);

    $this->post('/yonetim/kurs-olusturucu', cbBasics(['title' => 'Aynı Başlık']));
    expect(Course::where('title', 'Aynı Başlık')->orderBy('id')->pluck('slug')->all())->toBe(['ayni-baslik', 'ayni-baslik-2']);

    $this->post('/yonetim/kurs-olusturucu', cbBasics(['title' => 'Başka', 'slug' => 'ayni-baslik']))->assertSessionHasErrors('slug');
    $this->post('/yonetim/kurs-olusturucu', cbBasics(['title' => 'Başka', 'slug' => 'Büyük Harf']))->assertSessionHasErrors('slug');

    $this->getJson('/yonetim/kurs-olusturucu/adres?baslik='.urlencode('Aynı Başlık'))->assertOk()->assertJson(['slug' => 'ayni-baslik-3']);
    $this->getJson('/yonetim/kurs-olusturucu/adres?adres=ayni-baslik')->assertJson(['taken' => true, 'suggestion' => 'ayni-baslik-3']);
    $own = Course::firstWhere('slug', 'ayni-baslik');
    $this->getJson('/yonetim/kurs-olusturucu/adres?adres=ayni-baslik&kurs='.$own->id)->assertJson(['taken' => false]);
    $this->actingAs($this->student)->getJson('/yonetim/kurs-olusturucu/adres?baslik=x')->assertForbidden();
});

it('açıklama izin listesiyle temizlenir: script, olay öznitelikleri ve javascript: bağlantıları gider', function () {
    $dirty = '<p onclick="x()" style="color:red">Merhaba <b>kalın</b> <i>eğik</i></p><script>alert(1)</script>'
        .'<a href="javascript:alert(1)">tık</a><a href=" JaVa&#x09;Script:alert(2)">iki</a><a href="data:text/html;base64,xx">üç</a>'
        .'<a href="https://ornek.com/a?b=1" target="_blank" onmouseover="y()">iyi</a><img src="x" onerror="alert(3)"><iframe src="//kotu.test"></iframe>'
        .'<h1>Başlık</h1><div><span>açılır</span></div><ul><li>madde</li></ul><blockquote>alıntı</blockquote><!-- yorum -->';
    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)->not->toContain('script')->not->toContain('onclick')->not->toContain('onmouseover')->not->toContain('onerror')
        ->not->toContain('javascript')->not->toContain('data:')->not->toContain('iframe')->not->toContain('<img')->not->toContain('style')
        ->not->toContain('target')->not->toContain('<div')->not->toContain('yorum')
        ->not->toContain('<span')->toContain('<strong>kalın</strong>')->toContain('<em>eğik</em>')->toContain('<h2>Başlık</h2>');
    expect($clean)->toContain('<a href="https://ornek.com/a?b=1" rel="noopener nofollow">iyi</a>')
        ->toContain('tık')->toContain('iki')->toContain('açılır')->toContain('<ul><li>madde</li></ul>')->toContain('<blockquote>alıntı</blockquote>');
    expect(HtmlSanitizer::clean('<script>x</script>'))->toBeNull()->and(HtmlSanitizer::clean('  '))->toBeNull();

    // Oluşturucudan kayıtta da uygulanır
    $this->actingAs($this->admin)->post('/yonetim/kurs-olusturucu', cbBasics(['description' => $dirty]));
    expect(Course::firstWhere('title', 'Oluşturucu Kursu')->description)->not->toContain('javascript')->not->toContain('<script');
});

it('ücretsiz kurs: sitede "Ücretsiz", doğrudan kayıt; sıfır tutarlı sepet ödemesiz tamamlanır', function () {
    $free = Course::factory()->create(['title' => 'Bedava Kurs', 'price' => 0, 'is_free' => true, 'access_months' => 3]);
    Lesson::factory()->create(['course_id' => $free->id]);

    $this->get('/egitimler')->assertSee('Bedava Kurs')->assertSee('Ücretsiz');
    $this->get('/egitimler/'.$free->slug)->assertOk()->assertSee('Ücretsiz kaydol')->assertDontSee('Havale/EFT veya kart ile ödeme');
    $this->post('/egitimler/'.$free->slug.'/kaydol')->assertRedirect('/giris');

    $this->actingAs($this->student)->post('/egitimler/'.$free->slug.'/kaydol')->assertRedirect('/panel/egitimlerim/'.$free->slug.'/izle');
    $e = Enrollment::where('user_id', $this->student->id)->where('course_id', $free->id)->first();
    expect($e->isActive())->toBeTrue()->and($e->ends_at->format('Y-m-d'))->toBe('2027-03-24');
    $this->get('/panel/egitimlerim/'.$free->slug.'/izle')->assertOk();
    $this->get('/egitimler/'.$free->slug)->assertSee('Eğitime git');

    // Ücretli kursa bu yoldan kayıt olunamaz
    $paid = Course::factory()->create(['price' => 500_00]);
    $this->post('/egitimler/'.$paid->slug.'/kaydol')->assertSessionHas('cart_error');
    expect(Enrollment::where('course_id', $paid->id)->exists())->toBeFalse();

    // Sepetle: ücretsiz kurs → ödeme yöntemi sorulmadan sipariş tamamlanır
    $other = Course::factory()->create(['price' => 0, 'is_free' => true]);
    $buyer = User::factory()->create()->assignRole('ogrenci');
    $this->actingAs($buyer)->post('/sepet/ekle', ['type' => 'course', 'id' => $other->id])->assertRedirect('/sepet');
    $this->get('/odeme')->assertOk()->assertSee('Bu sipariş ücretsiz')->assertDontSee('Kredi / banka kartı');
    $res = $this->post('/odeme', ['billing_name' => 'Ali V.', 'billing_phone' => '0533', 'terms' => '1']);
    $order = Order::where('user_id', $buyer->id)->latest('id')->first();
    $res->assertRedirect('/odeme/sonuc/'.$order->number);
    expect($order->status->value)->toBe('paid')->and($order->total)->toBe(0)->and($order->payments()->first()->provider)->toBe('free')
        ->and(app(CourseAccess::class)->canAccess($buyer, $other))->toBeTrue();
});

it('hibrit: katalogda rozetle listelenir, oturum satın alımı erişim + bilet verir, takvimde görünür', function () {
    $hybrid = Course::factory()->hybrid()->create(['title' => 'Hibrit Program', 'price' => 2000_00, 'access_months' => 6]);
    $section = $hybrid->sections()->create(['title' => 'Bölüm 1', 'sort_order' => 1]);
    Lesson::factory()->create(['course_id' => $hybrid->id, 'section_id' => $section->id, 'title' => 'Online Ders 1']);
    $session = CourseSession::factory()->create(['course_id' => $hybrid->id, 'starts_at' => Carbon::parse('2027-01-10 10:00'), 'ends_at' => Carbon::parse('2027-01-10 16:00'), 'venue' => 'Girne']);

    $this->get('/egitimler')->assertOk()->assertSee('Hibrit Program')->assertSee('Hibrit');
    $this->get('/egitimler?tur=hibrit')->assertSee('Hibrit Program');
    $this->get('/egitimler/'.$hybrid->slug)->assertOk()->assertSee('Online Ders 1')->assertSee('Tarih seçin')->assertSee('Girne');
    $this->get('/etkinlikler')->assertOk()->assertSee('Hibrit Program');
    $this->get('/etkinlikler/'.$hybrid->slug)->assertNotFound(); // hibritin sayfası /egitimler altında

    $items = app(CalendarFeed::class)->public(Carbon::parse('2027-01-01'), Carbon::parse('2027-01-31 23:59'));
    expect($items->pluck('url'))->toContain(url('/egitimler/'.$hybrid->slug));

    $this->actingAs($this->student);
    $this->from('/egitimler/'.$hybrid->slug)->post('/sepet/ekle', ['type' => 'course', 'id' => $hybrid->id])->assertSessionHas('cart_error');
    $this->post('/sepet/ekle', ['type' => 'course_session', 'id' => $session->id])->assertRedirect('/sepet');
    $this->post('/odeme', ['method' => 'card', 'billing_name' => 'Ayşe Y.', 'billing_phone' => '0533', 'terms' => '1'])->assertRedirect();
    $order = Order::where('user_id', $this->student->id)->latest('id')->first();
    expect($order->total)->toBe(2000_00);

    expect(app(CompleteOrder::class)->handle($order, 'fake', 'T-HYB-1', 2000_00))->toBe('completed');
    $ticket = Ticket::where('user_id', $this->student->id)->where('course_session_id', $session->id)->first();
    $enrollment = Enrollment::where('user_id', $this->student->id)->where('course_id', $hybrid->id)->first();
    expect($ticket)->not->toBeNull()->and($enrollment->ends_at->format('Y-m-d'))->toBe('2027-06-24')
        ->and(app(CourseAccess::class)->canAccess($this->student, $hybrid))->toBeTrue()
        ->and(app(CourseAccess::class)->courses($this->student)->pluck('id'))->toContain($hybrid->id);
    $this->get('/panel/egitimlerim/'.$hybrid->slug.'/izle')->assertOk()->assertSee('Online Ders 1');
    $this->get('/panel/biletlerim')->assertOk()->assertSee('Hibrit Program');

    // Yönetim: Kurslar listesinde, hibrit süzgeciyle; oturumlar listesinde; müfredat ve oturum sayfaları açılır
    $this->actingAs($this->admin);
    $this->get('/yonetim/kurslar?tur=hibrit')->assertSee('Hibrit Program');
    $this->get('/yonetim/kurslar?tur=online')->assertDontSee('Hibrit Program');
    $this->get('/yonetim/etkinlikler')->assertDontSee('Hibrit Program');
    $this->get('/yonetim/oturumlar')->assertOk()->assertSee('Hibrit Program');
    $this->get('/yonetim/kurslar/'.$hybrid->id.'/mufredat')->assertOk();
    $this->get('/yonetim/etkinlikler/'.$hybrid->id.'/oturumlar')->assertOk();
    $this->get('/yonetim/kurslar/'.$hybrid->id.'?adim=mufredat')->assertOk()->assertSee('Online Ders 1')->assertSee('Yeni oturum');
    $this->get('/yonetim/etkinlikler/'.$hybrid->id)->assertRedirect('/yonetim/kurslar/'.$hybrid->id);
});

it('atölye / kamp: biçim ve konaklama kaydedilir, listede süzülür, etkinlik sayfasında görünür', function () {
    $this->actingAs($this->admin);
    $this->post('/yonetim/kurs-olusturucu', cbBasics(['kind' => 'camp', 'title' => 'Doğa Kampı', 'location' => 'Girne', 'accommodation' => 'Bungalov, 2 kişilik', 'is_live_online' => '1', 'level' => 'ileri']))
        ->assertSessionHasNoErrors();
    $camp = Course::firstWhere('title', 'Doğa Kampı');
    expect($camp->type)->toBe(CourseType::InPerson)->and($camp->format)->toBe(CourseFormat::Camp)
        ->and($camp->accommodation)->toBe('Bungalov, 2 kişilik')->and($camp->is_live_online)->toBeFalse()->and($camp->level)->toBeNull();

    $this->get('/yonetim/etkinlikler?tur=kamp')->assertSee('Doğa Kampı');
    $this->get('/yonetim/etkinlikler?tur=atolye')->assertDontSee('Doğa Kampı');
    $this->get('/yonetim/kurslar')->assertDontSee('Doğa Kampı');

    // Varsayılan kontenjan yeni oturum formunu doldurur
    $this->put(cbStep($camp, 'fiyat'), ['pricing' => 'paid', 'price' => '3.000', 'default_capacity' => '25'])->assertSessionHasNoErrors();
    expect($camp->fresh()->default_capacity)->toBe(25);
    $this->get('/yonetim/etkinlikler/'.$camp->id.'?adim=mufredat')->assertOk()->assertSee('value="25"', false);

    // Atölyeye geçiş: konaklama korunur
    $this->put(cbStep($camp, 'temel'), cbBasics(['kind' => 'workshop', 'title' => 'Doğa Kampı', 'accommodation' => 'Bungalov, 2 kişilik']));
    expect($camp->fresh()->format)->toBe(CourseFormat::Workshop);

    $camp->update(['status' => CourseStatus::Published, 'published_at' => now()]);
    CourseSession::factory()->create(['course_id' => $camp->id]);
    auth()->logout();
    $this->get('/etkinlikler/'.$camp->slug)->assertOk()->assertSee('Atölye')->assertSee('Konaklama')->assertSee('Bungalov, 2 kişilik');
});

it('danışmanlık kartı paket oluşturma sayfasına yönlendirir, kurs oluşturmaz', function () {
    $before = Course::count();
    $this->actingAs($this->admin)->post('/yonetim/kurs-olusturucu', ['kind' => 'consulting'])->assertRedirect(route('admin.consulting.packages').'#yeni-paket');
    expect(Course::count())->toBe($before);
    $this->get(route('admin.consulting.packages'))->assertOk()->assertSee('id="yeni-paket"', false);

    $this->actingAs($this->teacher)->post('/yonetim/kurs-olusturucu', ['kind' => 'consulting'])->assertForbidden();
    config(['morfik.features.appointments' => false]);
    $this->actingAs($this->admin)->get('/yonetim/kurslar/yeni')->assertDontSee('Seans paketi, randevu');
});

it('eğitmen yalnız kendi kursunu düzenler ve kendisine atanır; asistan oluşturamaz', function () {
    $mine = Course::factory()->draft()->create(['instructor_id' => $this->teacher->id, 'title' => 'Benim']);
    $theirs = Course::factory()->draft()->create(['instructor_id' => $this->otherTeacher->id, 'title' => 'Onun']);
    $this->actingAs($this->teacher);

    $this->get('/yonetim/kurslar/'.$mine->id.'?adim=fiyat')->assertOk()->assertDontSee('Paylar');
    $this->get('/yonetim/kurslar/'.$theirs->id)->assertForbidden();
    $this->put(cbStep($theirs, 'temel'), cbBasics(['title' => 'Ele geçirildi']))->assertForbidden();
    expect($theirs->fresh()->title)->toBe('Onun');

    $this->put(cbStep($mine, 'temel'), cbBasics(['title' => 'Benim Yeni', 'instructor_id' => $this->admin->id]))->assertSessionHasNoErrors();
    expect($mine->fresh()->title)->toBe('Benim Yeni')->and($mine->fresh()->instructor_id)->toBe($this->teacher->id);

    $this->post('/yonetim/kurs-olusturucu', cbBasics(['title' => 'Eğitmenin Kursu']));
    expect(Course::firstWhere('title', 'Eğitmenin Kursu')->instructor_id)->toBe($this->teacher->id);

    $this->actingAs($this->assistant)->post('/yonetim/kurs-olusturucu', cbBasics())->assertForbidden();
    $this->actingAs($this->assistant)->get('/yonetim/kurslar/yeni')->assertForbidden();
});

it('taslak önizleme: yetkili personel görür, ziyaretçi ve öğrenci 404 alır', function () {
    $draft = Course::factory()->draft()->create(['title' => 'Gizli Taslak', 'instructor_id' => $this->teacher->id]);
    $event = Course::factory()->inPerson()->draft()->create(['title' => 'Gizli Etkinlik']);

    $this->get('/egitimler/'.$draft->slug)->assertNotFound();
    $this->get('/etkinlikler/'.$event->slug)->assertNotFound();
    $this->actingAs($this->student)->get('/egitimler/'.$draft->slug)->assertNotFound();
    $this->actingAs($this->otherTeacher)->get('/egitimler/'.$draft->slug)->assertNotFound();

    $this->actingAs($this->teacher)->get('/egitimler/'.$draft->slug)->assertOk()->assertSee('Taslak önizleme')->assertSee('noindex', false);
    $this->actingAs($this->admin)->get('/egitimler/'.$draft->slug)->assertOk()->assertSee('Taslak önizleme')->assertSee('Kurs Oluşturucu’ya dön');
    $this->actingAs($this->assistant)->get('/etkinlikler/'.$event->slug)->assertOk()->assertSee('Taslak önizleme');

    // Yayındaki kursta afiş yok; önizlemede sepete eklenemez
    $live = Course::factory()->create();
    $this->actingAs($this->admin)->get('/egitimler/'.$live->slug)->assertOk()->assertDontSee('Taslak önizleme');
    $this->post('/sepet/ekle', ['type' => 'course', 'id' => $draft->id])->assertSessionHas('cart_error');
});

it('tür değişikliği: satış yoksa serbest, satış varsa reddedilir; hibrite geçen kurs doğru listede açılır', function () {
    $course = Course::factory()->draft()->create(['title' => 'Dönüşen']);
    $this->actingAs($this->admin);

    $this->put(cbStep($course, 'temel'), cbBasics(['kind' => 'in_person', 'title' => 'Dönüşen']))->assertRedirect('/yonetim/etkinlikler/'.$course->id);
    expect($course->fresh()->type)->toBe(CourseType::InPerson);
    $this->get('/yonetim/kurslar/'.$course->id)->assertRedirect('/yonetim/etkinlikler/'.$course->id);

    $this->put(cbStep($course, 'temel'), cbBasics(['kind' => 'hybrid', 'title' => 'Dönüşen']))->assertRedirect('/yonetim/kurslar/'.$course->id);
    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $course->id, 'source' => 'manual', 'status' => 'active']);
    $this->put(cbStep($course, 'temel'), cbBasics(['kind' => 'online', 'title' => 'Dönüşen']))->assertSessionHasErrors('kind');
    expect($course->fresh()->type)->toBe(CourseType::Hybrid);
});

it('otomatik kayıt JSON ile döner; hatada 422', function () {
    $course = Course::factory()->draft()->create();
    $this->actingAs($this->admin);

    $this->putJson(cbStep($course, 'fiyat'), ['pricing' => 'free', 'intent' => 'autosave'])->assertOk()
        ->assertJsonStructure(['ok', 'saved_at', 'checklist'])->assertJsonPath('status', 'draft');
    expect($course->fresh()->is_free)->toBeTrue()->and($course->fresh()->price)->toBe(0);
    $this->putJson(cbStep($course, 'temel'), ['kind' => 'online', 'title' => 'x', 'intent' => 'autosave'])->assertStatus(422)->assertJsonValidationErrors('title');
});

it('yönetim menüsü: Eğitim ve Yüz Yüze grupları, Kurs Oluşturucu bağlantısı', function () {
    $this->actingAs($this->admin);
    $menu = collect(Navigation::admin());
    expect($menu->firstWhere('url', '/yonetim/kurslar/yeni')['group'])->toBe('Eğitim')
        ->and($menu->firstWhere('url', '/yonetim/kurslar')['group'])->toBe('Eğitim')
        ->and($menu->firstWhere('url', '/yonetim/sinavlar')['group'])->toBe('Eğitim')
        ->and($menu->firstWhere('url', '/yonetim/etkinlikler')['group'])->toBe('Yüz Yüze')
        ->and($menu->firstWhere('url', '/yonetim/oturumlar')['label'])->toBe('Oturumlar & Yoklama')
        ->and($menu->firstWhere('url', '/yonetim/takvim')['group'])->toBe('Yüz Yüze');

    $html = $this->get('/yonetim/kurslar/yeni')->getContent();
    expect(substr_count($html, 'aria-current="page"'))->toBe(1); // yalnız "Kurs Oluşturucu" etkin

    $this->actingAs($this->assistant);
    expect(collect(Navigation::admin())->pluck('url'))->not->toContain('/yonetim/kurslar/yeni')->toContain('/yonetim/oturumlar');
});

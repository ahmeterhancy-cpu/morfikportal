<?php

use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
});

function instructor(string $name = 'Ece Demir', bool $public = true): InstructorProfile
{
    $user = User::factory()->create(['name' => $name, 'email' => str($name)->slug().'@t.test']);
    $user->assignRole('egitmen');

    return InstructorProfile::create(['user_id' => $user->id, 'slug' => str($name)->slug()->toString(), 'headline' => 'Psikolog', 'bio' => "Birinci paragraf.\n\nİkinci paragraf.", 'specialties' => 'Stres, Mindfulness', 'is_public' => $public, 'linkedin' => 'https://linkedin.com/in/x', 'website' => 'javascript:alert(1)']);
}

it('eğitmenler sayfası yalnız yayındaki profilleri listeler', function () {
    instructor('Ece Demir');
    instructor('Gizli Kişi', false);

    $this->get('/egitmenler')->assertOk()->assertSee('Ece Demir')->assertSee('Psikolog')->assertDontSee('Gizli Kişi');
});

it('profil sayfası biyografiyi, kursları ve güvenli bağlantıları gösterir', function () {
    $p = instructor();
    $course = Course::factory()->create(['instructor_id' => $p->user_id, 'title' => 'Sakin Zihin', 'status' => 'published', 'published_at' => now()->subDay()]);

    $html = $this->get('/egitmenler/'.$p->slug)->assertOk()->assertSee('Birinci paragraf.')->assertSee('İkinci paragraf.')->assertSee('Sakin Zihin')->getContent();

    expect($html)->toContain('linkedin.com/in/x')->not->toContain('javascript:alert')->and(substr_count($html, '<h1'))->toBe(1);
    $this->get('/egitimler/'.$course->slug)->assertOk()->assertSee('/egitmenler/'.$p->slug, false);
});

it('yayında olmayan profil 404 verir ve site haritasında yer almaz', function () {
    $p = instructor('Gizli Kişi', false);
    $pub = instructor('Açık Kişi');

    $this->get('/egitmenler/'.$p->slug)->assertNotFound();
    $this->get('/sitemap.xml')->assertSee('/egitmenler/'.$pub->slug, false)->assertDontSee($p->slug);
});

it('eğitmen kendi profilini düzenler ama yayınlayamaz', function () {
    $p = instructor('Ece Demir', false);

    $this->actingAs($p->user)->get('/yonetim/profilim')->assertOk()->assertSee('Biyografi');
    $this->actingAs($p->user)->put('/yonetim/profilim', ['headline' => 'Yeni unvan', 'bio' => 'Yeni bio', 'is_public' => '1', 'is_featured' => '1'])->assertSessionHasNoErrors();

    $p->refresh();
    expect($p->headline)->toBe('Yeni unvan')->and($p->is_public)->toBeFalse()->and($p->is_featured)->toBeFalse();
});

it('profilde geçersiz bağlantı reddedilir', function () {
    $p = instructor();
    $this->actingAs($p->user)->put('/yonetim/profilim', ['website' => 'javascript:alert(1)'])->assertSessionHasErrors('website');
});

it('öğrenci ve asistan eğitmen yönetimine giremez', function () {
    $p = instructor();
    foreach (['ogrenci', 'asistan'] as $role) {
        $u = User::factory()->create();
        $u->assignRole($role);
        $this->actingAs($u)->get('/yonetim/egitmenler')->assertForbidden();
        $this->actingAs($u)->put('/yonetim/egitmenler/'.$p->id, ['name' => 'x', 'email' => 'x@x.test'])->assertForbidden();
    }
    $this->actingAs($p->user)->get('/yonetim/egitmenler')->assertForbidden();
});

it('yönetici eğitmen ekler, parola belirleme bağlantısı gider, yayınlar', function () {
    Notification::fake();
    $admin = User::factory()->create();
    $admin->assignRole('yonetici');

    $this->actingAs($admin)->post('/yonetim/egitmenler', ['name' => 'Yeni Eğitmen', 'email' => 'yeni@egitmen.test', 'headline' => 'Koç'])->assertRedirect();

    $user = User::where('email', 'yeni@egitmen.test')->firstOrFail();
    expect($user->hasRole('egitmen'))->toBeTrue()->and($user->instructorProfile->slug)->toBe('yeni-egitmen')->and($user->instructorProfile->is_public)->toBeFalse();
    Notification::assertSentTo($user, \App\Notifications\QueuedResetPassword::class);

    $this->actingAs($admin)->put('/yonetim/egitmenler/'.$user->instructorProfile->id, ['name' => 'Yeni Eğitmen', 'email' => 'yeni@egitmen.test', 'is_public' => '1'])->assertSessionHasNoErrors();
    $this->get('/egitmenler/yeni-egitmen')->assertOk();
});

it('kursu olan eğitmenin yetkisi kaldırılamaz', function () {
    $admin = User::factory()->create();
    $admin->assignRole('yonetici');
    $p = instructor();
    Course::factory()->create(['instructor_id' => $p->user_id]);

    $this->actingAs($admin)->delete('/yonetim/egitmenler/'.$p->id)->assertSessionHas('error');
    expect($p->user->fresh()->hasRole('egitmen'))->toBeTrue();
});

it('Ömer Oklu profili başlangıç verisiyle yayında; biyografi ara başlık, liste ve alıntıyla biçimlenir', function () {
    $p = InstructorProfile::where('slug', 'omer-oklu')->firstOrFail();
    expect($p->name)->toBe('Ömer Oklu')->and($p->user->hasRole('egitmen'))->toBeTrue()->and($p->is_public)->toBeTrue();

    $this->get('/egitmenler')->assertOk()->assertSee('Ömer Oklu')->assertSee('Kuantum Düşünce Teknikleri Uygulayıcısı');
    $this->get('/egitmenler/omer-oklu')->assertOk()
        ->assertSee('<h3>Ben Kimim?</h3>', false)
        ->assertSee('<strong>Duygu Düğümlerini Çözme Yöntemi</strong>', false)
        ->assertSee('<li>Pandül Eğitimi</li>', false)
        ->assertSee('<blockquote>', false)
        ->assertDontSee('## ', false);

    // Kısa özet: Markdown işareti ve ara başlık içermez
    expect($p->bioExcerpt(60))->toStartWith('10 yılı aşkın')->not->toContain('#')->not->toContain('**');

    // Yeniden çalıştırmak çoğaltmaz, yönetimden yapılan düzenlemeyi ezmez
    $p->update(['headline' => 'Düzenlendi']);
    $this->seed(ProductionSeeder::class);
    expect(InstructorProfile::where('slug', 'omer-oklu')->count())->toBe(1)->and($p->fresh()->headline)->toBe('Düzenlendi');
});

it('biyografideki ham HTML kaçışlanır', function () {
    $p = instructor('Ece Demir');
    $p->update(['bio' => "Merhaba <script>alert(1)</script>\n\n[bağlantı](javascript:alert(1))"]);
    $this->get('/egitmenler/ece-demir')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('href="javascript:', false);
});

it('canlı online eğitimler profilde kendi başlığında, yüz yüze etkinliklerden ayrı listelenir', function () {
    $p = instructor('Ece Demir');
    Course::factory()->inPerson()->create(['instructor_id' => $p->user_id, 'title' => 'Canlı Kuantum', 'is_live_online' => true, 'status' => 'published', 'published_at' => now()->subDay()]);
    Course::factory()->inPerson()->create(['instructor_id' => $p->user_id, 'title' => 'Salon Atölyesi', 'status' => 'published', 'published_at' => now()->subDay()]);

    $html = $this->get('/egitmenler/ece-demir')->assertOk()->assertSee('Canlı online eğitimleri')->assertSee('Yüz yüze etkinlikleri')->getContent();
    expect(strpos($html, 'Canlı Kuantum'))->toBeLessThan(strpos($html, 'Yüz yüze etkinlikleri'))
        ->and(strpos($html, 'Salon Atölyesi'))->toBeGreaterThan(strpos($html, 'Yüz yüze etkinlikleri'));
});

it('yapılandırılmış veri (JSON-LD) geçerli @context içerir; Blade direktifine dönüşmez', function () {
    $p = instructor('Ece Demir');
    foreach (['/', '/sss', '/egitmenler/ece-demir'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        expect($m[1])->not->toBeEmpty();
        foreach ($m[1] as $json) {
            expect(json_decode($json, true))->toBeArray()->toHaveKey('@context', 'https://schema.org');
        }
    }
});

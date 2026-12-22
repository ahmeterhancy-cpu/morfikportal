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

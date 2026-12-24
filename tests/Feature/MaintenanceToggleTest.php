<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    @unlink(storage_path('framework/down'));
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->teacher = User::where('email', 'egitmen@demo.test')->first();
});

afterEach(function () {
    @unlink(storage_path('framework/down'));
});

it('yönetici Ayarlar’dan bakım modunu açar; ziyaretçi 503 görür, panel ve giriş açık kalır, yönetici çerezle siteyi gezer', function () {
    $this->actingAs($this->admin)->get('/yonetim/ayarlar')->assertOk()->assertSee('Bakım modu')->assertSee('Bakım moduna al');

    $response = $this->actingAs($this->admin)->put('/yonetim/bakim-modu', ['enabled' => 1])->assertRedirect()->assertSessionHas('status');
    expect(app()->isDownForMaintenance())->toBeTrue()
        ->and(app()->maintenanceMode()->data()['by'])->toBe($this->admin->name);
    $response->assertCookie('laravel_maintenance', null, false);
    $cookie = collect($response->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === 'laravel_maintenance');

    // Ziyaretçi
    auth()->logout();
    $this->flushSession();
    $this->get('/')->assertStatus(503);
    $this->get('/egitimler')->assertStatus(503);
    $this->get('/giris')->assertOk();

    // Yönetici: çerezle site, çerezsiz de panel
    $this->withUnencryptedCookie('laravel_maintenance', $cookie->getValue())->get('/')->assertOk();
    $this->actingAs($this->admin)->get('/yonetim')->assertOk()->assertSee('Bakım modu açık');
    $this->actingAs($this->admin)->get('/yonetim/ayarlar')->assertSee('Bakımı kapat, siteyi aç');

    $this->actingAs($this->admin)->put('/yonetim/bakim-modu', ['enabled' => 0])->assertRedirect();
    expect(app()->isDownForMaintenance())->toBeFalse();
    auth()->logout();
    $this->get('/')->assertOk();
});

it('bakımda panele giren yöneticiye atlama çerezi verilir; eğitmene verilmez', function () {
    $this->actingAs($this->admin)->put('/yonetim/bakim-modu', ['enabled' => 1]);

    $this->actingAs($this->admin)->get('/yonetim')->assertOk()->assertCookie('laravel_maintenance', null, false);
    $this->actingAs($this->teacher)->get('/yonetim')->assertOk()->assertCookieMissing('laravel_maintenance');
});

it('yalnız yönetici bakım modunu değiştirebilir', function () {
    $this->actingAs($this->teacher)->put('/yonetim/bakim-modu', ['enabled' => 1])->assertForbidden();
    expect(app()->isDownForMaintenance())->toBeFalse();
    auth()->logout();
    $this->put('/yonetim/bakim-modu', ['enabled' => 1])->assertRedirect('/giris');
    expect(app()->isDownForMaintenance())->toBeFalse();
});

it('ops gizli adresi tanımlıysa bakım açılırken aynı adres kullanılır', function () {
    config(['morfik.ops.maintenance_secret' => 'gizli-giris-2031']);
    $this->actingAs($this->admin)->put('/yonetim/bakim-modu', ['enabled' => 1]);
    expect(app()->maintenanceMode()->data()['secret'])->toBe('gizli-giris-2031');
    auth()->logout();
    $this->get('/gizli-giris-2031')->assertRedirect('/')->assertCookie('laravel_maintenance');
});

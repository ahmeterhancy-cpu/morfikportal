<?php

use App\Models\User;
use App\Support\Navigation;
use Database\Seeders\RoleSeeder;

it('ana sayfa site layout ile açılır', function () {
    $this->seed(Database\Seeders\ProductionSeeder::class);
    $this->get('/')->assertOk()->assertSee('Eğitimler')->assertSee('Giriş yap');
});

it('tasarım sistemi sayfası yerelde açılır', function () {
    $this->get('/_tasarim')->assertOk()->assertSee('Tasarım sistemi');
});

it('üretim dışında noindex gönderir', function () {
    $this->get('/')->assertSee('noindex', false);
});

it('kapalı modül menüde görünmez', function () {
    expect(collect(Navigation::site())->pluck('url'))->toContain('/danismanlik', '/uyelik');

    config(['morfik.features.appointments' => false, 'morfik.features.membership_page' => false]);

    expect(collect(Navigation::site())->pluck('url'))->not->toContain('/danismanlik')->not->toContain('/uyelik');
    expect(collect(Navigation::panel())->pluck('url'))->not->toContain('/panel/randevularim');
});

it('yönetim menüsü role göre süzülür', function () {
    $this->seed(RoleSeeder::class);
    $asistan = User::factory()->create()->assignRole('asistan');
    $yonetici = User::factory()->create()->assignRole('yonetici');

    $this->actingAs($asistan);
    $urls = collect(Navigation::admin())->pluck('url');
    expect($urls)->toContain('/yonetim/etkinlikler')->not->toContain('/yonetim/siparisler')->not->toContain('/yonetim/ayarlar');

    $this->actingAs($yonetici);
    expect(collect(Navigation::admin())->pluck('url'))->toContain('/yonetim/siparisler', '/yonetim/ayarlar');
});

it('hata sayfaları Türkçe ve bağımsız çalışır', function () {
    $this->get('/olmayan-sayfa')->assertNotFound()->assertSee('Sayfa bulunamadı');
});

it('bakım modu sayfası Türkçe', function () {
    $this->artisan('down');
    $this->get('/')->assertStatus(503)->assertSee('Bakım çalışması');
    $this->artisan('up');
});

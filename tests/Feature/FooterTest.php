<?php

use App\Support\Settings;
use Database\Seeders\ProductionSeeder;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
});

it('alt bilgide yer tutucu iletişim bilgisi göstermez', function () {
    app(Settings::class)->set('contact.phone', '[Telefon]');
    app(Settings::class)->set('contact.email', '[E-posta]');

    $html = $this->get('/egitimler')->assertOk()->getContent();
    $footer = substr($html, strpos($html, '<footer'));

    expect($footer)->not->toContain('[Telefon]')->not->toContain('[E-posta]')->not->toContain('tel:');
});

it('alt bilgide girilen iletişim ve sosyal medya bağlantılarını gösterir', function () {
    app(Settings::class)->set('contact.phone', '+90 392 000 00 00');
    app(Settings::class)->set('contact.email', 'merhaba@morfikportal.com');
    app(Settings::class)->set('social.instagram', 'https://instagram.com/morfikportal');

    $this->get('/egitimler')->assertOk()
        ->assertSee('href="tel:+903920000000"', false)
        ->assertSee('mailto:merhaba@morfikportal.com', false)
        ->assertSee('href="https://instagram.com/morfikportal"', false)
        ->assertSee('Kendine yeni bir kapı aç.', false);
});

it('ziyaretçiye giriş, üyeye panel bağlantısı gösterir', function () {
    $html = $this->get('/egitimler')->getContent();
    expect(substr($html, strpos($html, '<footer')))->toContain('/giris');

    $user = App\Models\User::factory()->create();
    $user->assignRole('ogrenci');
    $html = $this->actingAs($user)->get('/egitimler')->getContent();
    expect(substr($html, strpos($html, '<footer')))->toContain('/panel/siparislerim')->not->toContain('/giris"');
});

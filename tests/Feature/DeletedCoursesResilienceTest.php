<?php

use App\Models\Course;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;

/*
 * Canlıda yaşanan durum: tüm kurslar/etkinlikler yönetimden çöpe atıldı, onlara bağlı
 * oturum, bilet, kayıt, sertifika, yorum, soru, sipariş kayıtları duruyor.
 * Hiçbir sayfa 500 vermemeli.
 */
beforeEach(function () {
    $this->travelTo('2026-12-24 10:00');
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoSeeder::class);
    Review::query()->update(['status' => 'approved', 'show_on_home' => true]);
    Course::query()->get()->each->delete(); // çöpe at (soft delete)
});

$adminPages = ['yonetim', 'yonetim/abonelikler', 'yonetim/abonelikler/aboneler', 'yonetim/ana-sayfa', 'yonetim/bulten', 'yonetim/danismanlik',
    'yonetim/danismanlik/takvim', 'yonetim/danismanlik/paketler', 'yonetim/etkinlikler', 'yonetim/etkinlikler?durum=cop', 'yonetim/hakedisler',
    'yonetim/kuponlar', 'yonetim/kuponlar/yeni', 'yonetim/kurslar', 'yonetim/kurslar?durum=cop', 'yonetim/kurslar/yeni', 'yonetim/ogrenciler',
    'yonetim/oturumlar', 'yonetim/oturumlar?durum=tumu', 'yonetim/raporlar', 'yonetim/sertifikalar', 'yonetim/sinavlar', 'yonetim/siparisler',
    'yonetim/sorular', 'yonetim/takvim', 'yonetim/yorumlar', 'yonetim/ice-aktar', 'yonetim/kullanicilar', 'yonetim/egitmenler',
    'yonetim/sertifika-sablonlari', 'yonetim/mesajlar', 'yonetim/hesap-kapatma'];

it('kurslar silinince yönetim sayfaları hata vermez', function (string $page) {
    $admin = User::where('email', 'yonetici@demo.test')->first();
    $this->actingAs($admin)->get('/'.$page)->assertSuccessful();
})->with($adminPages);

it('kurslar silinince yönetimde öğrenci ve sipariş detayları hata vermez', function () {
    $admin = User::where('email', 'yonetici@demo.test')->first();
    $student = User::where('email', 'ogrenci@demo.test')->first();
    $this->actingAs($admin)->get('/yonetim/ogrenciler/'.$student->id)->assertSuccessful();
    foreach (Order::query()->limit(10)->get() as $order) {
        $this->actingAs($admin)->get('/yonetim/siparisler/'.$order->id)->assertSuccessful();
    }
});

it('kurslar silinince öğrenci paneli hata vermez', function (string $page) {
    $student = User::where('email', 'ogrenci@demo.test')->first();
    $this->actingAs($student)->get('/'.$page)->assertSuccessful();
})->with(['panel', 'panel/egitimlerim', 'panel/biletlerim', 'panel/sertifikalarim', 'panel/siparislerim', 'panel/sorularim',
    'panel/favorilerim', 'panel/randevularim', 'panel/hesabim', 'panel/abonelik', 'panel/dosyalarim']);

it('kurslar silinince herkese açık sayfalar hata vermez', function (string $page) {
    $this->get('/'.$page)->assertSuccessful();
})->with(['', 'egitimler', 'etkinlikler', 'etkinlikler/takvim', 'egitmenler', 'magaza', 'sss', 'blog', 'danismanlik', 'sitemap.xml', 'uyelik']);

it('kurslar silinince eğitmen sayfaları hata vermez', function () {
    foreach (\App\Models\InstructorProfile::query()->where('is_public', true)->limit(5)->get() as $profile) {
        $this->get('/egitmenler/'.$profile->slug)->assertSuccessful();
    }
});

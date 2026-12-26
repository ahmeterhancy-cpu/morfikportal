<?php

use App\Models\Course;
use Database\Seeders\DatabaseSeeder;

it('tarihi olmayan yayındaki etkinlik Etkinlikler sayfasında "Tarihi yakında" altında görünür', function () {
    $this->travelTo('2026-12-25 12:00');
    $this->seed(DatabaseSeeder::class);
    $event = Course::factory()->create(['type' => 'in_person', 'title' => 'Tarihsiz Atölye', 'slug' => 'tarihsiz-atolye', 'status' => 'published', 'published_at' => now()->subDay()]);
    $event->sessions()->delete();
    Course::factory()->create(['type' => 'in_person', 'title' => 'Taslak Atölye', 'slug' => 'taslak-atolye', 'status' => 'draft']);

    $this->get('/etkinlikler')->assertOk()->assertSee('Tarihi yakında')->assertSee('Tarihsiz Atölye')->assertDontSee('Taslak Atölye');
    $this->get('/etkinlikler?gecmis=1')->assertOk()->assertDontSee('Tarihsiz Atölye');
});

it('yüz yüze eğitimler Eğitimler sayfasında da listelenir ve etkinlik sayfasına bağlanır', function () {
    $this->travelTo('2026-12-25 12:00');
    $this->seed(DatabaseSeeder::class);
    Course::factory()->create(['type' => 'in_person', 'title' => 'Yüz Yüze Kuantum', 'slug' => 'yuz-yuze-kuantum', 'status' => 'published', 'published_at' => now()->subDay()]);
    Course::factory()->create(['type' => 'online', 'title' => 'Online Nefes', 'slug' => 'online-nefes', 'status' => 'published', 'published_at' => now()->subDay()]);

    $this->get('/egitimler')->assertOk()->assertSee('Yüz Yüze Kuantum')->assertSee('/etkinlikler/yuz-yuze-kuantum', false)->assertSee('Online Nefes');
    $this->get('/egitimler?tur=yuz-yuze')->assertOk()->assertSee('Yüz Yüze Kuantum')->assertDontSee('Online Nefes');
    $this->get('/egitimler?tur=online')->assertOk()->assertSee('Online Nefes')->assertDontSee('Yüz Yüze Kuantum');
});

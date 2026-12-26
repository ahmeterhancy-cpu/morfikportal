<?php

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;

it('ana sayfa Mağaza bölümü kitap olmayan ürünleri de gösterir ve mağazaya bağlanır', function () {
    $this->travelTo('2026-12-26 12:00');
    $this->seed(DatabaseSeeder::class);
    Product::factory()->create(['title' => 'Dijital Meditasyon Seti', 'slug' => 'dijital-meditasyon-seti']);
    Product::factory()->physical()->create(['title' => 'Kargolu Defter', 'slug' => 'kargolu-defter']);

    $this->get('/')->assertOk()->assertSee('Dijital Meditasyon Seti')->assertSee('Kargolu Defter')->assertSee('/magaza/kargolu-defter', false);
});

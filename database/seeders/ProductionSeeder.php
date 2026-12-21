<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Canlıda gereken zorunlu veri (ops `seed-required`). İdempotent: tekrar çalıştırılabilir.
 * Yönetimden düzenlenen içerik firstOrCreate ile eklenir, var olan kayıt ezilmez.
 * Faz 2'de kategoriler, yasal sayfa iskeletleri, SSS, kitaplar, kurslar, ana sayfa blokları eklenir.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SettingSeeder::class,
        ]);
    }
}

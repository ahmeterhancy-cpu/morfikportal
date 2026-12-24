<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Canlıda gereken zorunlu veri (ops `seed-required`). İdempotent: tekrar çalıştırılabilir.
 * Kurs, etkinlik, paket ve plan içeriği yönetim panelinden girilir; burada yalnız iskelet var.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SettingSeeder::class,
            ContentSeeder::class,
            CertificateTemplateSeeder::class,
            SiteContentSeeder::class,
        ]);
    }
}

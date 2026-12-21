<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Yerelde Production + (Faz 2'den sonra) Demo; canlıda yalnız ProductionSeeder çalıştırılır. */
    public function run(): void
    {
        $this->call(ProductionSeeder::class);
    }
}

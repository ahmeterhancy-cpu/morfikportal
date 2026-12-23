<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Yerelde Production + Demo; canlıda DemoSeeder asla çalışmaz (yalnız ProductionSeeder). */
    public function run(): void
    {
        $this->call(ProductionSeeder::class);

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}

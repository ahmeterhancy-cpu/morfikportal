<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * config/morfik.php › defaults değerlerini settings tablosuna yazar.
 * İdempotent: var olan (yönetimden değiştirilmiş) ayar ezilmez.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach ((array) config('morfik.defaults', []) as $group => $values) {
            foreach ((array) $values as $key => $value) {
                Setting::firstOrCreate(['group' => $group, 'key' => $key], ['value' => $value]);
            }
        }
    }
}

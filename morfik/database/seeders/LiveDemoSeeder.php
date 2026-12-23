<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * CANLIDA, bakım modunda içerik önizlemesi için demo katalog (kullanıcı kararı 24.12.2026).
 * DemoSeeder'dan farkı: yasal metinler yayımlanmaz, demo yönetici/asistan açılmaz ve
 * tüm *@demo.test hesaplarına tahmin edilemez parola verilir (bilinen "password" ile giriş olmaz).
 * Yayına çıkmadan önce demo verisi silinmelidir (docs/ilerleme.md).
 */
class LiveDemoSeeder extends Seeder
{
    public function run(): void
    {
        DemoSeeder::$live = true;
        try {
            $this->call(DemoSeeder::class);
        } finally {
            DemoSeeder::$live = false;
        }

        // Tek bir rastgele parolanın özeti: kimse bilmez, yüzlerce bcrypt hesabıyla zaman aşımı da olmaz
        User::where('email', 'like', '%@demo.test')->update(['password' => Hash::make(Str::random(40)), 'remember_token' => null]);
    }
}

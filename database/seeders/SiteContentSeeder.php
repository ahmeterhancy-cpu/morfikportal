<?php

namespace Database\Seeders;

use App\Models\HomeBlock;
use Illuminate\Database\Seeder;

/**
 * Site içeriği eklentileri (idempotent): mevcut kurulumlarda ana sayfaya "Blogdan" bloğu
 * (kapalı) eklenir; yönetici Ana Sayfa'dan açar. Var olan blok ezilmez.
 */
class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        if (HomeBlock::count() > 0 && ! HomeBlock::where('type', 'posts')->exists()) {
            $before = HomeBlock::where('type', 'newsletter')->value('sort_order');
            $order = $before ?? ((int) HomeBlock::max('sort_order') + 1);
            if ($before !== null) {
                HomeBlock::where('sort_order', '>=', $before)->increment('sort_order');
            }
            HomeBlock::create(['type' => 'posts', 'title' => 'Blogdan', 'settings' => ['limit' => 3], 'is_active' => false, 'sort_order' => $order]);
        }
    }
}

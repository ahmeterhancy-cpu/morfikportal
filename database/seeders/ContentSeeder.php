<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\HomeBlock;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Zorunlu içerik iskeleti (database/seeders/data/*.json). İdempotent: var olan kayıt ezilmez,
 * yönetimden yapılan değişiklikler korunur. [Köşeli] metinler yer tutucudur.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->json('categories') as $i => $row) {
            Category::firstOrCreate(['slug' => $row['slug']], $row + ['sort_order' => $i]);
        }

        foreach ($this->json('pages') as $row) {
            Page::firstOrCreate(['slug' => $row['slug']], $row + ['published_at' => $row['status'] === 'published' ? now() : null]);
        }

        foreach ($this->json('faq') as $i => $row) {
            Faq::firstOrCreate(['question' => $row['question']], $row + ['sort_order' => $i]);
        }

        if (HomeBlock::count() === 0) {
            foreach ($this->json('home_blocks') as $i => $row) {
                HomeBlock::create($row + ['sort_order' => $i]);
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function json(string $name): array
    {
        return json_decode((string) file_get_contents(database_path("seeders/data/{$name}.json")), true, 512, JSON_THROW_ON_ERROR);
    }
}

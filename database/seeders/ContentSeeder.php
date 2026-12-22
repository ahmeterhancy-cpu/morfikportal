<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\HomeBlock;
use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Zorunlu içerik iskeleti (database/seeders/data/*.json). İdempotent: var olan kayıt ezilmez,
 * yönetimden yapılan değişiklikler korunur. [Köşeli] metinler yer tutucudur.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->copyImages();

        // Üyelik planları (fiyat ve maddeler kullanıcı kararı, 23.12.2026); yönetimden değiştirilirse ezilmez
        foreach ($this->json('plans') as $row) {
            \App\Models\SubscriptionPlan::firstOrCreate(['slug' => $row['slug']], $row);
        }

        // Gerçek eğitmenler (data/instructors.json). Hesap yoksa açılır; e-posta yer tutucu (.invalid) — yönetimden gerçeğiyle değiştirilir.
        // Profil bir kez oluşturulur; yönetimden yapılan düzenleme ezilmez.
        foreach ($this->json('instructors') as $row) {
            $user = \App\Models\User::firstOrCreate(['email' => $row['email']], [
                'name' => $row['name'], 'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(40)), 'email_verified_at' => now(),
            ]);
            $user->assignRole('egitmen');
            \App\Models\InstructorProfile::firstOrCreate(['user_id' => $user->id], [
                'slug' => $row['slug'], 'headline' => $row['headline'], 'specialties' => $row['specialties'], 'bio' => $row['bio'],
                'is_public' => true, 'is_featured' => $row['is_featured'] ?? false, 'sort_order' => $row['sort_order'] ?? 0,
            ]);
        }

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

    /** Site görselleri (lisans: docs/09) database/seeders/images → public/uploads/seed. Var olan dosya ezilmez. */
    private function copyImages(): void
    {
        $disk = Storage::disk('public_uploads');
        foreach (glob(database_path('seeders/images/*.jpg')) ?: [] as $file) {
            $target = 'seed/'.basename($file);
            if (! $disk->exists($target)) {
                $disk->put($target, (string) file_get_contents($file));
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function json(string $name): array
    {
        return json_decode((string) file_get_contents(database_path("seeders/data/{$name}.json")), true, 512, JSON_THROW_ON_ERROR);
    }
}

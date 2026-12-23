<?php

use App\Enums\OpsAction;
use App\Models\Course;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\LiveDemoSeeder;
use Illuminate\Support\Facades\Hash;

it('canlı demo tohumu katalog kurar ama bilinen parolalı hesap ve yasal yayın bırakmaz', function () {
    $this->travelTo(now()->setDate(2026, 12, 24)->setTime(12, 0));
    $this->seed(LiveDemoSeeder::class);

    expect(Course::count())->toBeGreaterThan(0)
        ->and(User::where('email', 'yonetici@demo.test')->exists())->toBeFalse()
        ->and(User::where('email', 'asistan@demo.test')->exists())->toBeFalse()
        ->and(Page::where('kind', 'legal')->where('status', 'published')->exists())->toBeFalse()
        ->and(DemoSeeder::$live)->toBeFalse();

    $demo = User::where('email', 'like', '%@demo.test')->get();
    expect($demo)->not->toBeEmpty();
    $demo->each(fn (User $u) => expect(Hash::check('password', $u->password))->toBeFalse());
});

it('seed-demo ops eylemi LiveDemoSeeder çalıştırır', function () {
    expect(OpsAction::SeedDemo->command())->toBe(['db:seed', ['--class' => LiveDemoSeeder::class, '--force' => true]]);
});

it('PDF üretimi uygulamanın public yolunu kullanır (Yöntem B: public_html ayrı)', function () {
    expect(config('dompdf.public_path'))->toBe(public_path());
});

<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ConsultingPackageFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'title' => Str::title($title),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'sessions_count' => 3,
            'duration_minutes' => 60,
            'price' => 3000_00,
            'validity_days' => 180,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CourseFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'type' => CourseType::Online,
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'summary' => fake()->sentence(12),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'category_id' => Category::factory(),
            'price' => fake()->numberBetween(5, 60) * 100_00, // kuruş
            'status' => CourseStatus::Published,
            'published_at' => now(),
            'certificate_enabled' => true,
            'is_featured' => false,
            'in_subscription' => false,
        ];
    }

    public function inPerson(): static
    {
        return $this->state(fn () => ['type' => CourseType::InPerson, 'location' => 'Lefkoşa']);
    }

    public function hybrid(): static
    {
        return $this->state(fn () => ['type' => CourseType::Hybrid, 'location' => 'Lefkoşa']);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => CourseStatus::Draft, 'published_at' => null]);
    }
}

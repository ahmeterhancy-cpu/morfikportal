<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class LessonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'title' => rtrim(fake()->sentence(4), '.'),
            'type' => 'video',
            'video_provider' => 'youtube',
            'video_ref' => 'dQw4w9WgXcQ',
            'duration_seconds' => fake()->numberBetween(300, 1800),
            'sort_order' => 0,
        ];
    }
}

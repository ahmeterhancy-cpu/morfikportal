<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseSessionFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(7, 60))->setTime(10, 0);

        return [
            'course_id' => Course::factory()->inPerson(),
            'title' => null,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(6),
            'venue' => 'Lefkoşa',
            'capacity' => 20,
            'status' => 'scheduled',
            'waitlist_enabled' => true,
        ];
    }
}

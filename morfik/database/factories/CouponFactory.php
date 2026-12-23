<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CouponFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => strtoupper(fake()->unique()->bothify('????##')), 'type' => 'percent', 'value' => 10, 'scope' => 'all', 'is_active' => true];
    }

    public function fixed(int $kurus): static
    {
        return $this->state(fn () => ['type' => 'fixed', 'value' => $kurus]);
    }
}

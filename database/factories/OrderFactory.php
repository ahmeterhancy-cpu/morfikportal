<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'MP-'.fake()->unique()->numberBetween(100000, 999999),
            'user_id' => User::factory(),
            'status' => OrderStatus::Pending,
            'subtotal' => 1000_00,
            'discount_total' => 0,
            'total' => 1000_00,
            'payment_method' => 'card',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => OrderStatus::Paid, 'paid_at' => now()]);
    }
}

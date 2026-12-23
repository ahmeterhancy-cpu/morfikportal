<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->words(3, true);

        return [
            'title' => Str::title($title), 'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'type' => 'digital', 'is_book' => false, 'summary' => 'Örnek ürün.', 'price' => 20000,
            'file_path' => 'products/test.pdf', 'file_name' => 'test.pdf', 'file_size' => 1024,
            'is_published' => true,
        ];
    }

    public function physical(int $stock = 5): static
    {
        return $this->state(['type' => 'physical', 'stock' => $stock, 'file_path' => null, 'file_name' => null, 'file_size' => null]);
    }

    public function book(): static
    {
        return $this->state(['is_book' => true]);
    }
}

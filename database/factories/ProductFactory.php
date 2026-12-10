<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(2),
            'type' => fake()->randomElement(ProductType::cases())->value,
            'quantity' => fake()->randomDigitNotNull(),
            'price' => fake()->randomFloat(2, 200, 5000),
        ];
    }
}

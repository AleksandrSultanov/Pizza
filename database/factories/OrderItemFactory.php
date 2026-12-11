<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        $product = Product::factory()->create();

        return [
            'order_id' => Order::factory(),
            'title' => $product->title,
            'product_id' => $product->id,
            'quantity' => fake()->randomDigitNotNull(),
            'unit_price' => fake()->randomFloat(2, 2000, 50000),
        ];
    }
}

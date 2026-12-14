<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_order_from_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'quantity' => 5,
        ]);
        $user->cartItems()->create([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response = $this->asApi($user)->postJson('/api/orders', [
            'delivery_time' => now()->addDay()->toDateTimeString(),
        ]);

        $response->assertCreated();
        $response->assertJsonFragment([
            'phone' => $user->phone,
        ]);
        $response->assertJsonPath('items.0.title', $product->title);
    }

    public function test_store_rejects_empty_cart(): void
    {
        $user = User::factory()->create();

        $response = $this->asApi($user)->postJson('/api/orders', [
            'delivery_time' => now()->addDay()->toDateTimeString(),
        ]);

        $response->assertUnprocessable();
    }

    public function test_index_returns_only_own_orders(): void
    {
        $user = User::factory()->create();
        $own = Order::factory()->create([
            'user_id' => $user->id,
        ]);
        $other = Order::factory()->create();

        $response = $this->asApi($user)->getJson('/api/orders');

        $response->assertOk();
        $ids = collect($response->json())->pluck('id');
        $this->assertTrue($ids->contains($own->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->getJson('/api/orders');

        $response->assertUnauthorized();
    }

    public function test_show_returns_own_order(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->asApi($user)->getJson('/api/orders/'.$order->id);

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $order->id,
        ]);
    }

    public function test_show_hides_foreign_order(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create();

        $response = $this->asApi($user)->getJson('/api/orders/'.$order->id);

        $response->assertNotFound();
    }
}

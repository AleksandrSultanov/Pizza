<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_returns_empty_cart(): void
    {
        $user = User::factory()->create();

        $response = $this->asApi($user)->getJson('/api/cart');

        $response->assertOk();
        $response->assertJson([
            'items' => [],
        ]);
    }

    public function test_show_requires_authentication(): void
    {
        $response = $this->getJson('/api/cart');

        $response->assertUnauthorized();
    }

    public function test_store_adds_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'quantity' => 5,
        ]);

        $response = $this->asApi($user)->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertOk();
        $response->assertJsonFragment([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_store_rejects_zero_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->asApi($user)->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 0,
        ]);

        $response->assertUnprocessable();
    }

    public function test_update_replaces_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'quantity' => 5,
        ]);
        $user->cartItems()->create([
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response = $this->asApi($user)->patchJson('/api/cart/'.$product->id, [
            'quantity' => 3,
        ]);

        $response->assertOk();
        $response->assertJsonFragment([
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
    }

    public function test_update_rejects_missing_cart_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->asApi($user)->patchJson('/api/cart/'.$product->id, [
            'quantity' => 1,
        ]);

        $response->assertUnprocessable();
    }

    public function test_destroy_removes_cart_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $user->cartItems()->create([
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response = $this->asApi($user)->deleteJson('/api/cart/'.$product->id);

        $response->assertOk();
        $response->assertJson([
            'items' => [],
        ]);
    }

    public function test_destroy_rejects_missing_cart_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->asApi($user)->deleteJson('/api/cart/'.$product->id);

        $response->assertUnprocessable();
    }
}

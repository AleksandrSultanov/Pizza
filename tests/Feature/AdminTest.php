<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_product(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
        ]);

        $response = $this->asApi($admin)->postJson('/api/products', [
            'title' => 'Margherita',
            'price' => 500,
            'quantity' => 10,
            'type' => 'pizza',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('products', [
            'title' => 'Margherita',
        ]);
    }

    public function test_user_cannot_create_product(): void
    {
        $user = User::factory()->create();

        $response = $this->asApi($user)->postJson('/api/products', [
            'title' => 'Margherita',
            'price' => 500,
            'quantity' => 10,
            'type' => 'pizza',
        ]);

        $response->assertForbidden();
    }

    public function test_admin_updates_product(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
        ]);
        $product = Product::factory()->create();

        $response = $this->asApi($admin)->patchJson('/api/products/'.$product->id, [
            'title' => 'New title',
            'price' => $product->price,
            'quantity' => $product->quantity,
            'type' => $product->type,
        ]);

        $response->assertOk();
        $response->assertJsonFragment([
            'title' => 'New title',
        ]);
    }

    public function test_update_product_requires_authentication(): void
    {
        $product = Product::factory()->create();

        $response = $this->patchJson('/api/products/'.$product->id, [
            'title' => 'New title',
            'price' => $product->price,
            'quantity' => $product->quantity,
            'type' => $product->type,
        ]);

        $response->assertUnauthorized();
    }

    public function test_admin_deletes_product(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
        ]);
        $product = Product::factory()->create();

        $response = $this->asApi($admin)->deleteJson('/api/products/'.$product->id);

        $response->assertOk();
        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }

    public function test_user_cannot_delete_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->asApi($user)->deleteJson('/api/products/'.$product->id);

        $response->assertForbidden();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
        ]);
    }

    public function test_admin_lists_all_orders(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
        ]);
        $order = Order::factory()->create();

        $response = $this->asApi($admin)->getJson('/api/admin/orders');

        $response->assertOk();
        $ids = collect($response->json())->pluck('id');
        $this->assertTrue($ids->contains($order->id));
    }

    public function test_user_cannot_list_all_orders(): void
    {
        $user = User::factory()->create();

        $response = $this->asApi($user)->getJson('/api/admin/orders');

        $response->assertForbidden();
    }

    public function test_admin_moves_order_to_delivering(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
        ]);
        $order = Order::factory()->create([
            'status' => OrderStatus::Working,
        ]);

        $response = $this->asApi($admin)->patchJson('/api/admin/orders/'.$order->id, [
            'status' => OrderStatus::Delivering->value,
        ]);

        $response->assertOk();
        $response->assertJsonFragment([
            'status' => OrderStatus::Delivering->value,
        ]);
    }

    public function test_admin_cannot_repeat_delivering_status(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
        ]);
        $order = Order::factory()->create([
            'status' => OrderStatus::Delivering,
        ]);

        $response = $this->asApi($admin)->patchJson('/api/admin/orders/'.$order->id, [
            'status' => OrderStatus::Delivering->value,
        ]);

        $response->assertUnprocessable();
    }
}

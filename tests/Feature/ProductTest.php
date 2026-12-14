<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_products(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson('/api/products');

        $response->assertOk();
        $response->assertJsonFragment([
            'title' => $product->title,
        ]);
    }

    public function test_show_returns_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson('/api/products/'.$product->id);

        $response->assertOk();
        $response->assertJsonFragment([
            'title' => $product->title,
        ]);
    }

    public function test_show_missing_product_returns_not_found(): void
    {
        $response = $this->getJson('/api/products/99999');

        $response->assertNotFound();
    }
}

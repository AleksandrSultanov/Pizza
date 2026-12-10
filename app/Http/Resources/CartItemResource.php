<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function __construct(Product $product, private readonly int $quantity)
    {
        parent::__construct($product);
    }

    /**
     * Transform the resource into an array.
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'price' => $this->price,
            'quantity' => $this->quantity,
            'stock' => (int)$this->resource->quantity,
        ];
    }
}

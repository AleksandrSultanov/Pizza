<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCartRequest;
use App\Http\Requests\UpdateCartRequest;
use App\Models\Product;
use App\Services\CartService;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show()
    {
        return $this->cart->show(auth('api')->user());
    }

    public function store(StoreCartRequest $request)
    {
        return $this->cart->add(auth('api')->user(), $request->validated());
    }

    public function update(UpdateCartRequest $request, Product $product)
    {
        return $this->cart->update(
            auth('api')->user(),
            $product,
            (int) $request->validated('quantity'),
        );
    }

    public function destroy(Product $product)
    {
        return $this->cart->remove(auth('api')->user(), $product);
    }
}

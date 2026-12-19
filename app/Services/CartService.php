<?php

namespace App\Services;

use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(private CartChecker $checker) {}

    public function add(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data) {
            $this->lockUser($user);
            $product = Product::query()->findOrFail($data['product_id']);
            $cart = $this->quantities($user);
            $cart[$product->id] = (int) ($cart[$product->id] ?? 0) + (int) $data['quantity'];
            $this->assertAllowed($cart);

            $user->cartItems()->updateOrCreate(
                ['product_id' => $product->id],
                ['quantity' => $cart[$product->id]],
            );

            return $this->show($user);
        });
    }

    public function update(User $user, Product $product, int $quantity): array
    {
        return DB::transaction(function () use ($user, $product, $quantity) {
            $this->lockUser($user);
            $cart = $this->quantities($user);
            $this->assertPresent($cart, $product);
            $cart[$product->id] = $quantity;
            $this->assertAllowed($cart);

            $user->cartItems()
                ->where('product_id', $product->id)
                ->update(['quantity' => $quantity]);

            return $this->show($user);
        });
    }

    public function remove(User $user, Product $product): array
    {
        return DB::transaction(function () use ($user, $product) {
            $this->lockUser($user);
            $cart = $this->quantities($user);
            $this->assertPresent($cart, $product);

            $user->cartItems()
                ->where('product_id', $product->id)
                ->delete();

            return $this->show($user);
        });
    }

    public function show(User $user): array
    {
        $items = $user->cartItems()
            ->with('product')
            ->get();

        return [
            'items' => $items->map(
                fn (CartItem $item) => new CartItemResource($item->product, $item->quantity),
            )->values(),
        ];
    }

    private function lockUser(User $user): void
    {
        User::query()->whereKey($user->id)->lockForUpdate()->first();
    }

    private function quantities(User $user): array
    {
        return $user->cartItems()
            ->lockForUpdate()
            ->pluck('quantity', 'product_id')
            ->all();
    }

    private function assertPresent(array $cart, Product $product): void
    {
        if (array_key_exists($product->id, $cart)) {
            return;
        }

        throw ValidationException::withMessages([
            'cart' => 'Такого товара в корзине нет',
        ]);
    }

    private function assertAllowed(array $cart): void
    {
        $products = Product::query()
            ->whereIn('id', array_keys($cart))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $message = $this->checker->message($products, $cart);

        if ($message === null) {
            return;
        }

        throw ValidationException::withMessages([
            'cart' => $message,
        ]);
    }
}

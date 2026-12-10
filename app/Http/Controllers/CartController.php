<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    private const int PIZZA_LIMIT = 10;

    private const int DRINK_LIMIT = 20;

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $user = auth('api')->user();
        $product = Product::query()->findOrFail($data['product_id']);
        $cart = $user->cartItems()
            ->pluck('quantity', 'product_id')
            ->all();

        $cart[$product->id] = (int)($cart[$product->id] ?? 0) + (int)$data['quantity'];
        $rejected = $this->rejectExceeded($cart);
        if ($rejected !== null) {
            return $rejected;
        }
        $user->cartItems()->updateOrCreate(
            ['product_id' => $product->id],
            ['quantity' => $cart[$product->id]],
        );
        return $this->show();
    }

    private function rejectExceeded(array $cart): ?JsonResponse
    {
        $products = $this->products($cart);
        $message = $this->stockMessage($products, $cart)
            ?? $this->limitMessage($products, $cart);

        if ($message === null) {
            return null;
        }

        return $this->reject($message);
    }

    private function products(array $cart): Collection
    {
        return Product::query()
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');
    }

    private function stockMessage(Collection $products, array $cart): ?string
    {
        $titles = [];

        foreach ($cart as $id => $line) {
            $product = $products->get($id);

            if ($product === null) {
                continue;
            }

            if ($this->lineQuantity($line) > $product->quantity) {
                $titles[] = $product->title;
            }
        }

        if ($titles === []) {
            return null;
        }

        $label = count($titles) === 1 ? 'товара' : 'товаров';

        return 'Недостаточно ' . $label . ' «' . implode('», «', $titles) . '» на складе';
    }

    private function lineQuantity(mixed $line): int
    {
        if (is_array($line)) {
            return (int)($line['quantity'] ?? 0);
        }

        return (int)$line;
    }

    private function limitMessage(Collection $products, array $cart): ?string
    {
        $pizzas = 0;
        $drinks = 0;
        foreach ($cart as $id => $line) {
            $type = $products->get($id)?->type;
            $quantity = $this->lineQuantity($line);
            if ($type === ProductType::Pizza->value) {
                $pizzas += $quantity;
            } elseif ($type === ProductType::Drink->value) {
                $drinks += $quantity;
            }
        }
        $exceeded = array_filter([
            $pizzas > self::PIZZA_LIMIT ? 'пиццам' : null,
            $drinks > self::DRINK_LIMIT ? 'напиткам' : null,
        ]);
        if ($exceeded === []) {
            return null;
        }
        return 'Превышен лимит по ' . implode(' и ', $exceeded);
    }

    private function reject(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], 422);
    }

    public function show()
    {
        $items = auth('api')->user()
            ->cartItems()
            ->with('product')
            ->get();

        return [
            'items' => $items->map(
                fn(CartItem $item) => new CartItemResource($item->product, $item->quantity),
            )->values(),
        ];
    }

    public function update(Request $request, Product $product)
    {
        $quantity = (int)$request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ])['quantity'];
        $user = auth('api')->user();
        $cart = $user->cartItems()
            ->pluck('quantity', 'product_id')
            ->all();

        $missing = $this->rejectIfMissing($cart, $product);
        if ($missing !== null) {
            return $missing;
        }

        $cart[$product->id] = $quantity;
        $rejected = $this->rejectExceeded($cart);
        if ($rejected !== null) {
            return $rejected;
        }
        $user->cartItems()
            ->where('product_id', $product->id)
            ->update(['quantity' => $quantity]);
        return $this->show();
    }

    private function rejectIfMissing(array $cart, Product $product): ?JsonResponse
    {
        if (array_key_exists($product->id, $cart)) {
            return null;
        }

        return $this->reject('Такого товара в корзине нет');
    }

    public function destroy(Product $product)
    {
        $user = auth('api')->user();
        $cart = $user->cartItems()
            ->pluck('quantity', 'product_id')
            ->all();

        $missing = $this->rejectIfMissing($cart, $product);
        if ($missing !== null) {
            return $missing;
        }

        $user->cartItems()
            ->where('product_id', $product->id)
            ->delete();
        return $this->show();
    }
}

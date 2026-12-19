<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private CartChecker $checker) {}

    public function place(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $cartItems = $user->cartItems()->lockForUpdate()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Корзина пуста',
                ]);
            }

            $products = Product::query()
                ->whereIn('id', $cartItems->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $lines = [];

            foreach ($cartItems as $item) {
                $lines[$item->product_id] = (int) $item->quantity;
            }

            $message = $this->checker->message($products, $lines);

            if ($message !== null) {
                throw ValidationException::withMessages([
                    'cart' => $message,
                ]);
            }

            $total = 0;
            $prepared = [];

            foreach ($cartItems as $item) {
                $product = $products->get($item->product_id);
                $quantity = (int) $item->quantity;
                $prepared[] = ['product' => $product, 'quantity' => $quantity];
                $total += $quantity * $product->price;
            }

            $order = $user->orders()->create([
                'status' => OrderStatus::Working,
                'total_price' => $total,
                'order_date' => now(),
                'delivery_time' => $data['delivery_time'],
                'phone' => $user->phone,
                'email' => $user->email,
                'address' => $user->address,
            ]);

            foreach ($prepared as $line) {
                $product = $line['product'];
                $quantity = $line['quantity'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'title' => $product->title,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                ]);
                $product->decrement('quantity', $quantity);
            }

            $user->cartItems()->delete();

            return $order->load('items');
        });
    }

    public function updateStatus(Order $order, string $status): Order
    {
        $next = OrderStatus::from($status);

        if ($order->status !== OrderStatus::Working || $next !== OrderStatus::Delivering) {
            throw ValidationException::withMessages([
                'status' => 'Можно перевести только из «В работе» в «Доставляется»',
            ]);
        }

        $order->update([
            'status' => $next,
        ]);

        return $order->load('items');
    }
}

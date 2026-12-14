<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderController extends Controller
{
    /**
     * @throws Throwable
     */
    public function store(Request $request) {
        $data = $request->validate([
            'delivery_time' => ['required', 'date', 'after:now'],
        ]);
        $user = auth('api')->user();

        $order = DB::transaction(function () use ($user, $data) {
            $cartItems = $user->cartItems()->with('product')->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Корзина пуста',
                ]);
            }
            $products = Product::query()
                ->whereIn('id', $cartItems->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $titles = [];
            $pizzas = 0;
            $drinks = 0;
            $total = 0;
            $lines = [];

            foreach ($cartItems as $item) {
                $product = $products->get($item->product_id);
                $quantity = (int) $item->quantity;

                if ($product === null || $quantity > $product->quantity) {
                    $titles[] = $product->title ?? 'товар';
                    continue;
                }

                if ($product->type === ProductType::Pizza->value) {
                    $pizzas += $quantity;
                } elseif ($product->type === ProductType::Drink->value) {
                    $drinks += $quantity;
                }

                $lines[] = ['product' => $product, 'quantity' => $quantity];
                $total += $quantity * $product->price;
            }

            if ($titles !== []) {
                throw ValidationException::withMessages([
                    'cart' => 'Недостаточно товара «'.implode('», «', $titles).'» на складе',
                ]);
            }

            $exceeded = array_filter([
                $pizzas > CartController::PIZZA_LIMIT ? 'пиццам' : null,
                $drinks > CartController::DRINK_LIMIT ? 'напиткам' : null,
            ]);
            if ($exceeded !== []) {
                throw ValidationException::withMessages([
                    'cart' => 'Превышен лимит по '.implode(' и ', $exceeded),
                ]);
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

            foreach ($lines as $line) {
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

        return response()->json($order, 201);
    }

    public function index() {
        return auth('api')->user()
            ->orders()
            ->with('items')
            ->latest('order_date')
            ->get();
    }

    public function show(int $order)
    {
        return auth('api')->user()
            ->orders()
            ->with('items')
            ->findOrFail($order);
    }

    public function adminIndex()
    {
        return Order::query()
            ->with('items')
            ->latest('order_date')
            ->get();
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $next = OrderStatus::from($data['status']);

        if ($order->status !== OrderStatus::Working || $next !== OrderStatus::Delivering) {
            return response()->json([
                'message' => 'Можно перевести только из «В работе» в «Доставляется»',
            ], 422);
        }

        $order->update([
            'status' => $next,
        ]);

        return $order->load('items');
    }
}

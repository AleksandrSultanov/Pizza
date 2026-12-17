<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function store(StoreOrderRequest $request)
    {
        $order = $this->orders->place(auth('api')->user(), $request->validated());

        return response()->json($order, 201);
    }

    public function index()
    {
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

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order)
    {
        return $this->orders->updateStatus($order, $request->validated('status'));
    }
}

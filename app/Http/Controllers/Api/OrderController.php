<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Order::latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:32|unique:orders,code',
            'items' => 'required|array|min:1',
            'items.*' => 'required|integer|min:1',
            'total' => 'required|numeric|min:0',
        ]);

        $order = Order::create([
            'code' => $validated['code'],
            'items' => $validated['items'],
            'total' => $validated['total'],
            'status' => Order::STATUS_WAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUSES[0],
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil dibuat',
            'data' => $order,
        ], 201);
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'required', 'string', Rule::in(Order::STATUSES)],
            'payment_status' => ['sometimes', 'required', 'string', Rule::in(Order::PAYMENT_STATUSES)],
        ]);

        $order->update($validated);

        return response()->json([
            'message' => 'Status pesanan berhasil diperbarui',
            'data' => $order->refresh(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(array_keys(Order::STATUSES))]]);

        return view('admin.orders.index', [
            'orders' => Order::with('items')->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->orderByDesc('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('items')]);
    }

    public function update(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Order::STATUSES))]]);
        $orders->transition($order, $data['status']);

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng.');
    }
}

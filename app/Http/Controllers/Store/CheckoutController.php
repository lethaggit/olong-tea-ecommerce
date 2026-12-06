<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ShoppingCart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index(ShoppingCart $cart)
    {
        $snapshot = $cart->snapshot();
        try {
            $items = $cart->quote($snapshot['items']);
        } catch (ValidationException $exception) {
            return redirect()->route('cart.index')->withErrors($exception->errors());
        }
        $quote = session('checkout.quote');
        if (! $quote || $quote['items'] !== $items) {
            $quote = ['code' => 'OL-'.Str::ulid(), 'items' => $items];
            session(['checkout.quote' => $quote]);
        }

        return view('store.checkout', [...$snapshot, 'quote' => $quote]);
    }

    public function store(Request $request, ShoppingCart $cart, OrderService $orders)
    {
        $code = $request->validate(['order_code' => 'required|string|size:29'])['order_code'];
        $completed = session('checkout.orders', []);
        if (in_array($code, $completed, true)) {
            return redirect()->route('checkout.success', $code);
        }

        $quote = session('checkout.quote');
        if (! $quote || ! hash_equals($quote['code'], $code)) {
            return redirect()->route('checkout.index')->withErrors(['cart' => 'Phiên thanh toán đã thay đổi. Vui lòng kiểm tra lại đơn.']);
        }
        $request->merge([
            'recipient_name' => trim((string) $request->input('recipient_name')),
            'recipient_phone' => preg_replace('/^\+84/', '0', preg_replace('/[\s.()-]/', '', (string) $request->input('recipient_phone'))),
            'shipping_address' => trim((string) $request->input('shipping_address')),
        ]);
        $contact = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => ['required', 'regex:/^0[0-9]{9}$/'],
            'shipping_address' => 'required|string|max:300',
        ]);

        $current = $cart->quote($cart->snapshot()['items']);
        if ($current !== $quote['items']) {
            return redirect()->route('checkout.index')->withErrors(['cart' => 'Giỏ hàng hoặc giá bán vừa thay đổi. Vui lòng xác nhận lại.']);
        }

        $order = $orders->place($code, $quote['items'], $contact);
        session(['checkout.orders' => array_slice([...$completed, $order->order_code], -10)]);
        session()->forget(['cart', 'checkout.quote']);

        return redirect()->route('checkout.success', $order->order_code);
    }

    public function success(Order $order)
    {
        abort_unless(in_array($order->order_code, session('checkout.orders', []), true), 404);
        $order->load('items');

        return view('store.success', compact('order'));
    }
}

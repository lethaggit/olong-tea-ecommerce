<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ShoppingCart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(ShoppingCart $cart)
    {
        return view('store.cart', $cart->snapshot());
    }

    public function store(Request $request, Product $product, ShoppingCart $cart)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:99']);
        $quantity = (int) session('cart.'.$product->id, 0) + (int) $data['quantity'];
        if ($quantity > 99) {
            return back()->withErrors(['cart' => 'Mỗi sản phẩm tối đa 99 gói trong giỏ.']);
        }
        $cart->put($product, $quantity);

        return back()->with('success', 'Đã thêm trà vào giỏ hàng.');
    }

    public function update(Request $request, Product $product, ShoppingCart $cart)
    {
        abort_unless(array_key_exists($product->id, session('cart', [])), 404);
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:99']);
        $cart->put($product, (int) $data['quantity']);

        return redirect()->route('cart.index')->with('success', 'Đã cập nhật giỏ hàng.');
    }

    public function destroy(int $product)
    {
        $cart = session('cart', []);
        unset($cart[$product]);
        session(['cart' => $cart]);
        session()->forget('checkout.quote');

        return redirect()->route('cart.index')->with('success', 'Đã bỏ sản phẩm khỏi giỏ.');
    }
}

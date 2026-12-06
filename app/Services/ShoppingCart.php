<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ShoppingCart
{
    public function snapshot(): array
    {
        $quantities = session('cart', []);
        $products = Product::with('category')->whereIn('id', array_keys($quantities))->get()->keyBy('id');
        $items = collect($quantities)->map(function ($quantity, $id) use ($products) {
            $product = $products->get($id);

            return [
                'id' => (int) $id,
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => $product?->price ?? 0,
                'line_total' => ($product?->price ?? 0) * $quantity,
                'available' => $product && $product->is_active && $product->stock_quantity >= $quantity,
            ];
        })->values();

        return ['items' => $items, 'total' => $items->sum('line_total')];
    }

    public function put(Product $product, int $quantity): void
    {
        if (! $product->is_active || $quantity > $product->stock_quantity) {
            throw ValidationException::withMessages(['cart' => 'Sản phẩm đang hết hàng hoặc số lượng vượt tồn kho.']);
        }

        $cart = session('cart', []);
        if (! array_key_exists($product->id, $cart) && count($cart) >= 20) {
            throw ValidationException::withMessages(['cart' => 'Giỏ hàng tối đa 20 loại sản phẩm.']);
        }

        $cart[$product->id] = $quantity;
        session(['cart' => $cart]);
        session()->forget('checkout.quote');
    }

    public function quote(Collection $items): array
    {
        if ($items->isEmpty() || $items->contains(fn ($item) => ! $item['available'])) {
            throw ValidationException::withMessages(['cart' => 'Hãy kiểm tra giỏ hàng, có sản phẩm hết hàng hoặc đã ngừng bán.']);
        }

        return $items->map(fn ($item) => [
            'id' => $item['id'],
            'quantity' => $item['quantity'],
            'unit_price' => $item['unit_price'],
        ])->all();
    }
}

<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function place(string $code, array $quote, array $contact): Order
    {
        try {
            return DB::transaction(function () use ($code, $quote, $contact) {
                $existing = Order::where('order_code', $code)->first();
                if ($existing) {
                    return $existing;
                }

                if ($quote === []) {
                    throw ValidationException::withMessages(['cart' => 'Giỏ hàng đang trống.']);
                }

                $customer = Customer::where('phone', $contact['recipient_phone'])->first();
                if (! $customer) {
                    try {
                        $customer = Customer::create([
                            'full_name' => $contact['recipient_name'],
                            'phone' => $contact['recipient_phone'],
                            'created_at' => now('UTC'),
                        ]);
                    } catch (QueryException $exception) {
                        if (! str_contains($exception->getMessage(), 'UQ_CUSTOMERS_PHONE')) {
                            throw $exception;
                        }
                        $customer = Customer::where('phone', $contact['recipient_phone'])->firstOrFail();
                    }
                }

                // The unique order code serializes retries before any stock is deducted.
                $order = Order::create([
                    ...$contact,
                    'customer_id' => $customer->id,
                    'order_code' => $code,
                    'status' => 'PENDING',
                    'ordered_at' => now('UTC'),
                ]);

                foreach (collect($quote)->sortBy('id') as $line) {
                    $product = Product::whereKey($line['id'])->lockForUpdate()->first();
                    if (! $product || ! $product->is_active || $line['quantity'] < 1
                        || $line['quantity'] > $product->stock_quantity) {
                        throw ValidationException::withMessages(['cart' => 'Có sản phẩm không đủ tồn kho. Vui lòng kiểm tra lại giỏ hàng.']);
                    }
                    if ($product->price !== $line['unit_price']) {
                        throw ValidationException::withMessages(['cart' => 'Giá trà vừa thay đổi. Vui lòng tải lại trang thanh toán để xác nhận giá mới.']);
                    }

                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'quantity' => $line['quantity'],
                        'unit_price' => $product->price,
                    ]);
                    $product->decrement('stock_quantity', $line['quantity']);
                }

                return $order;
            }, 3);
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'UQ_ORDERS_CODE')) {
                throw $exception;
            }

            return Order::where('order_code', $code)->firstOrFail();
        }
    }

    public function transition(Order $order, string $status): void
    {
        DB::transaction(function () use ($order, $status) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status === $status) {
                return;
            }
            if (! in_array($status, Order::TRANSITIONS[$lockedOrder->status], true)) {
                throw ValidationException::withMessages(['status' => 'Trạng thái đơn vừa thay đổi hoặc chuyển trạng thái không hợp lệ.']);
            }

            if ($status === 'CANCELLED') {
                $items = $lockedOrder->items()->orderBy('product_id')->get();
                foreach ($items as $item) {
                    $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                    if ($product->stock_quantity + $item->quantity > 999999999) {
                        throw ValidationException::withMessages(['status' => 'Tồn kho sau hoàn hàng vượt giới hạn cho phép.']);
                    }
                    $product->increment('stock_quantity', $item->quantity);
                }
            }

            $lockedOrder->update([
                'status' => $status,
                'completed_at' => $status === 'COMPLETED' ? now('UTC') : null,
            ]);
        }, 3);
    }
}

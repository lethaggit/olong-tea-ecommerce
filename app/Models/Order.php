<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Order extends Model
{
    public const STATUSES = [
        'PENDING' => 'Chờ xác nhận',
        'CONFIRMED' => 'Đã xác nhận',
        'SHIPPING' => 'Đang giao',
        'COMPLETED' => 'Hoàn tất',
        'CANCELLED' => 'Đã hủy',
    ];

    public const TRANSITIONS = [
        'PENDING' => ['CONFIRMED', 'CANCELLED'],
        'CONFIRMED' => ['SHIPPING', 'CANCELLED'],
        'SHIPPING' => ['COMPLETED'],
        'COMPLETED' => [],
        'CANCELLED' => [],
    ];

    public $timestamps = false;

    protected $fillable = [
        'customer_id', 'order_code', 'recipient_name', 'recipient_phone',
        'shipping_address', 'status', 'ordered_at', 'completed_at',
    ];

    protected $casts = ['ordered_at' => 'datetime', 'completed_at' => 'datetime'];

    protected function asDateTime($value)
    {
        // Oracle stores these TIMESTAMP columns as UTC without an offset.
        if (is_string($value)) {
            return Carbon::parse($value, 'UTC')->utc();
        }

        return parent::asDateTime($value);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getTotalAttribute(): int
    {
        return $this->items->sum(fn (OrderItem $item) => $item->quantity * $item->unit_price);
    }
}

<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $attributes = [
        'status' => OrderStatus::Pending->value,
    ];

    protected $fillable = [
        'customer_id',
        'expected_delivery_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->order_number = 'ORD-'.Str::upper((string) Str::ulid());
        });
    }

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'expected_delivery_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}

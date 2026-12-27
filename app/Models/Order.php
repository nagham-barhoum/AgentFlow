<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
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

    public function scopeOverdue(Builder $query, CarbonImmutable $asOf): Builder
    {
        return $query->whereIn('status', OrderStatus::activeValues())
            ->where('expected_delivery_at', '<', $asOf->utc());
    }

    public function scopeOverdueThisWeek(Builder $query, CarbonImmutable $asOf): Builder
    {
        return $query->overdue($asOf)->where('expected_delivery_at', '>=', BusinessTime::weekStart($asOf));
    }

    public function isOverdue(CarbonInterface $asOf): bool
    {
        return $this->status->next() !== null && $this->expected_delivery_at->lt($asOf);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}

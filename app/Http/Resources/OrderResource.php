<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer_id' => $this->customer_id,
            'customer' => $this->whenLoaded('customer', fn (): array => $this->customer->only(['id', 'name'])),
            'status' => $this->status->value,
            'is_overdue' => $this->resource->isOverdue(now('UTC')->startOfSecond()),
            'expected_delivery_at' => $this->expected_delivery_at->setTimezone(OrderService::BUSINESS_TIMEZONE)->toIso8601String(),
            'delivered_at' => $this->delivered_at?->setTimezone(OrderService::BUSINESS_TIMEZONE)->toIso8601String(),
        ];
    }
}

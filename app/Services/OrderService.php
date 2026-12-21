<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OrderService
{
    public const BUSINESS_TIMEZONE = 'Asia/Riyadh';

    /** @return LengthAwarePaginator<int, Order> */
    public function paginate(?string $overdue, ?int $page): LengthAwarePaginator
    {
        $query = Order::query()->with('customer:id,name');

        if ($overdue !== null) {
            $now = CarbonImmutable::now('UTC');

            $query->whereIn('status', OrderStatus::activeValues())
                ->where('expected_delivery_at', '<', $now);

            if ($overdue === 'this_week') {
                $weekStart = $now->setTimezone(self::BUSINESS_TIMEZONE)->startOfWeek(CarbonInterface::MONDAY);

                $query->where('expected_delivery_at', '>=', $weekStart->utc())
                    ->where('expected_delivery_at', '<', $weekStart->addWeek()->utc());
            }
        }

        return $query->orderBy('expected_delivery_at')->orderBy('id')->paginate(15, page: $page);
    }

    public function create(int $customerId, string $localDeadline): Order
    {
        $deadline = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $localDeadline, self::BUSINESS_TIMEZONE)->utc();

        if ($deadline <= CarbonImmutable::now('UTC')) {
            throw ValidationException::withMessages([
                'expected_delivery_at' => __('The expected delivery time must be in the future.'),
            ]);
        }

        return Order::query()->create([
            'customer_id' => $customerId,
            'expected_delivery_at' => $deadline,
        ]);
    }

    public function changeStatus(Order $order, OrderStatus $target, User $actor): Order
    {
        $current = $order->status;

        if ($current->next() === null || ($target !== OrderStatus::Cancelled && $target !== $current->next())) {
            throw ValidationException::withMessages([
                'status' => __('This order cannot move to the requested status.'),
            ]);
        }

        if ($target === OrderStatus::Cancelled) {
            Gate::forUser($actor)->authorize('cancel', $order);
        }

        $updated = Order::query()
            ->whereKey($order->getKey())
            ->where('status', $current->value)
            ->update([
                'status' => $target->value,
                'delivered_at' => $target === OrderStatus::Delivered ? CarbonImmutable::now('UTC') : null,
            ]);

        if ($updated === 0) {
            throw new ConflictHttpException(__('The order status changed. Reload the order and try again.'));
        }

        return $order->refresh();
    }
}

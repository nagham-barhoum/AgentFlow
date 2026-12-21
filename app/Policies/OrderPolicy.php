<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function cancel(User $user, Order $order): bool
    {
        return match ($user->role) {
            UserRole::Admin => $order->status->next() !== null,
            UserRole::Staff => $order->status === OrderStatus::Pending,
        };
    }
}

<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->role === 'admin'
            || $user->role === 'cashier'
            || $order->user_id === $user->id;
    }

    public function update(User $user, Order $order): bool
    {
        if ($order->status !== 'pending') {
            return false;
        }

        return $user->role === 'admin'
            || $order->user_id === $user->id
            || ($user->role === 'cashier' && $user->activeCashRegister !== null);
    }

    public function checkout(User $user, Order $order): bool
    {
        return in_array($user->role, ['admin', 'cashier'], true)
            && $user->activeCashRegister !== null
            && $order->status === 'pending';
    }
}

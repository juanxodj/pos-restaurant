<?php

namespace App\Policies;

use App\Models\OrderDetail;
use App\Models\User;

class OrderDetailPolicy
{
    public function update(User $user, OrderDetail $detail): bool
    {
        return app(OrderPolicy::class)->update($user, $detail->order);
    }

    public function delete(User $user, OrderDetail $detail): bool
    {
        return app(OrderPolicy::class)->update($user, $detail->order);
    }

    public function updateStatus(User $user, OrderDetail $detail): bool
    {
        return in_array($user->role, ['admin', 'cashier', 'kitchen'], true)
            && in_array($detail->status, ['pending', 'cooking'], true);
    }
}

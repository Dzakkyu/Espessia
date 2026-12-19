<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'penjual';
    }

    public function view(User $user, Order $order): bool
    {
        return $user->role === 'penjual' || $order->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['pembeli', 'penjual'], true);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->role === 'penjual';
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Order $order): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Order $order): bool
    {
        return false;
    }
}

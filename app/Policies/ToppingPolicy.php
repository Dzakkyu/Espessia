<?php

namespace App\Policies;

use App\Models\Topping;
use App\Models\User;

class ToppingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'penjual';
    }

    public function view(User $user, Topping $topping): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === 'penjual';
    }

    public function update(User $user, Topping $topping): bool
    {
        return $user->role === 'penjual';
    }

    public function delete(User $user, Topping $topping): bool
    {
        return $user->role === 'penjual';
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Topping $topping): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Topping $topping): bool
    {
        return false;
    }
}

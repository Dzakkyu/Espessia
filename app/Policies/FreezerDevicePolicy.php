<?php

namespace App\Policies;

use App\Models\FreezerDevice;
use App\Models\User;

class FreezerDevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'penjual';
    }

    public function view(User $user, FreezerDevice $freezerDevice): bool
    {
        return $user->role === 'penjual' && $freezerDevice->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === 'penjual';
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, FreezerDevice $freezerDevice): bool
    {
        return $user->role === 'penjual' && $freezerDevice->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, FreezerDevice $freezerDevice): bool
    {
        return $user->role === 'penjual' && $freezerDevice->user_id === $user->id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, FreezerDevice $freezerDevice): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, FreezerDevice $freezerDevice): bool
    {
        return false;
    }
}

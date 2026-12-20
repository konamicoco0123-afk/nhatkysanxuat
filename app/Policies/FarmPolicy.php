<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\User;

class FarmPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('farmer', 'officer', 'inspector');
    }

    public function view(User $user, Farm $farm): bool
    {
        return $user->hasRole('officer', 'inspector')
            || ($user->hasRole('farmer') && $user->farm_id === $farm->id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('officer');
    }

    public function update(User $user, Farm $farm): bool
    {
        return $user->hasRole('officer');
    }

    public function delete(User $user, Farm $farm): bool
    {
        return $user->hasRole('officer');
    }
}

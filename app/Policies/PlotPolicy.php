<?php

namespace App\Policies;

use App\Models\Plot;
use App\Models\User;

class PlotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('farmer', 'officer', 'inspector');
    }

    public function view(User $user, Plot $plot): bool
    {
        return $user->hasRole('officer', 'inspector')
            || ($user->hasRole('farmer') && $user->farm_id === $plot->farm_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('officer')
            || ($user->hasRole('farmer') && $user->farm_id !== null);
    }

    public function update(User $user, Plot $plot): bool
    {
        return $user->hasRole('officer');
    }

    public function delete(User $user, Plot $plot): bool
    {
        return $user->hasRole('officer');
    }
}

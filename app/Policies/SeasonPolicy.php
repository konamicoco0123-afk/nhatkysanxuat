<?php

namespace App\Policies;

use App\Models\Season;
use App\Models\User;

class SeasonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('farmer', 'officer', 'inspector');
    }

    public function view(User $user, Season $season): bool
    {
        return $user->hasRole('officer', 'inspector') || $this->belongsToFarm($user, $season);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('farmer') && $user->farm_id !== null;
    }

    public function update(User $user, Season $season): bool
    {
        return $this->belongsToFarm($user, $season);
    }

    public function delete(User $user, Season $season): bool
    {
        return false;
    }

    private function belongsToFarm(User $user, Season $season): bool
    {
        return $user->hasRole('farmer')
            && $user->farm_id !== null
            && $season->plot?->farm_id === $user->farm_id;
    }
}

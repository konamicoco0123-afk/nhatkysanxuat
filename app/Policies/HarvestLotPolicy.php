<?php

namespace App\Policies;

use App\Models\HarvestLot;
use App\Models\Season;
use App\Models\User;

class HarvestLotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('farmer', 'officer', 'inspector');
    }

    public function view(User $user, HarvestLot $harvestLot): bool
    {
        return $user->hasRole('officer', 'inspector') || $this->belongsToFarm($user, $harvestLot);
    }

    public function create(User $user, ?Season $season = null): bool
    {
        return $season === null
            ? $user->hasRole('farmer') && $user->farm_id !== null
            : $user->can('update', $season);
    }

    public function update(User $user, HarvestLot $harvestLot): bool
    {
        return false;
    }

    public function delete(User $user, HarvestLot $harvestLot): bool
    {
        return false;
    }

    private function belongsToFarm(User $user, HarvestLot $harvestLot): bool
    {
        return $user->hasRole('farmer')
            && $user->farm_id !== null
            && $harvestLot->season?->plot?->farm_id === $user->farm_id;
    }
}

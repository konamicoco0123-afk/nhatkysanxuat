<?php

namespace App\Policies;

use App\Models\DiaryEvent;
use App\Models\Season;
use App\Models\User;

class DiaryEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('farmer', 'officer', 'inspector');
    }

    public function view(User $user, DiaryEvent $diaryEvent): bool
    {
        return $user->hasRole('officer', 'inspector') || $this->belongsToFarm($user, $diaryEvent);
    }

    public function create(User $user, ?Season $season = null): bool
    {
        return $season === null
            ? $user->hasRole('farmer') && $user->farm_id !== null
            : $user->can('update', $season);
    }

    public function update(User $user, DiaryEvent $diaryEvent): bool
    {
        return $this->belongsToFarm($user, $diaryEvent);
    }

    public function delete(User $user, DiaryEvent $diaryEvent): bool
    {
        return $this->belongsToFarm($user, $diaryEvent);
    }

    private function belongsToFarm(User $user, DiaryEvent $diaryEvent): bool
    {
        return $user->hasRole('farmer')
            && $user->farm_id !== null
            && $diaryEvent->season?->plot?->farm_id === $user->farm_id;
    }
}

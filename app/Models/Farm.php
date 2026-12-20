<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Farm extends Model
{
    protected $fillable = [
        'name',
        'address',
        'phone',
    ];

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole('farmer')) {
            $query->whereKey($user->farm_id);

            return;
        }

        if (! $user->hasRole('officer', 'inspector')) {
            $query->whereKey([]);
        }
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class);
    }
}

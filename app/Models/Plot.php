<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plot extends Model
{
    protected $fillable = [
        'farm_id',
        'name',
        'area_m2',
        'location',
    ];

    protected function casts(): array
    {
        return [
            'area_m2' => 'decimal:2',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole('farmer')) {
            $query->where('farm_id', $user->farm_id);

            return;
        }

        if (! $user->hasRole('officer', 'inspector')) {
            $query->whereKey([]);
        }
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class);
    }
}

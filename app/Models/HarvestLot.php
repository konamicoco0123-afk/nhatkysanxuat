<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HarvestLot extends Model
{
    protected $fillable = [
        'season_id',
        'lot_code',
        'harvested_at',
        'quantity_kg',
    ];

    protected function casts(): array
    {
        return [
            'harvested_at' => 'datetime',
            'quantity_kg' => 'decimal:3',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole('farmer')) {
            $query->whereHas('season.plot', fn (Builder $plotQuery) => $plotQuery->where('farm_id', $user->farm_id));

            return;
        }

        if (! $user->hasRole('officer', 'inspector')) {
            $query->whereKey([]);
        }
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Season extends Model
{
    protected $fillable = [
        'plot_id',
        'crop_id',
        'started_at',
        'ended_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'ended_at' => 'date',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole('farmer')) {
            $query->whereHas('plot', fn (Builder $plotQuery) => $plotQuery->where('farm_id', $user->farm_id));

            return;
        }

        if (! $user->hasRole('officer', 'inspector')) {
            $query->whereKey([]);
        }
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }

    public function diaryEvents(): HasMany
    {
        return $this->hasMany(DiaryEvent::class);
    }

    public function harvestLots(): HasMany
    {
        return $this->hasMany(HarvestLot::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(SeasonInspection::class);
    }
}

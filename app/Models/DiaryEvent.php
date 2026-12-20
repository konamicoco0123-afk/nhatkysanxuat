<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DiaryEvent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'season_id',
        'user_id',
        'type',
        'event_at',
        'material_batch_id',
        'quantity',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'event_at' => 'datetime',
            'quantity' => 'decimal:3',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function materialBatch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}

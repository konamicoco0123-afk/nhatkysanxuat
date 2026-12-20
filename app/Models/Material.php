<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    protected $fillable = [
        'name',
        'type',
        'active_ingredient',
        'unit',
        'phi_days',
        'is_allowed',
    ];

    protected function casts(): array
    {
        return [
            'phi_days' => 'integer',
            'is_allowed' => 'boolean',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MaterialBatch::class);
    }

    public function scopeWithUnexpiredStock(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query->withSum([
            'batches as qty_remaining_total' => fn (Builder $batchQuery): Builder => $batchQuery->whereDate('expiry_date', '>=', $today),
        ], 'qty_remaining');
    }

    public function scopeLowOnUnexpiredStock(Builder $query, int $threshold): Builder
    {
        $today = today()->toDateString();

        return $query
            ->whereRaw(
                '(SELECT COALESCE(SUM(qty_remaining), 0) FROM material_batches WHERE material_batches.material_id = materials.id AND material_batches.expiry_date >= ?) < ?',
                [$today, $threshold],
            )
            ->withUnexpiredStock();
    }
}

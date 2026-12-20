<?php

namespace App\Models;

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

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }
}

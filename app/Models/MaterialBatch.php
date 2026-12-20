<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialBatch extends Model
{
    protected $fillable = [
        'material_id',
        'supplier',
        'batch_no',
        'expiry_date',
        'qty_in',
        'qty_remaining',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'qty_in' => 'decimal:3',
            'qty_remaining' => 'decimal:3',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function diaryEvents(): HasMany
    {
        return $this->hasMany(DiaryEvent::class);
    }
}

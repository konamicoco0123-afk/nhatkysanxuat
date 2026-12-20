<?php

namespace App\Models;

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
}

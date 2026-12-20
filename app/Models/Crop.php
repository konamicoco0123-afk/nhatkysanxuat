<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Crop extends Model
{
    protected $fillable = [
        'name',
    ];

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class);
    }
}

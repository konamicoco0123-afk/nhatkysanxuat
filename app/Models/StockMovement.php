<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'material_batch_id',
        'type',
        'qty',
        'moved_at',
        'diary_event_id',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'moved_at' => 'datetime',
        ];
    }

    public function materialBatch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class);
    }

    public function diaryEvent(): BelongsTo
    {
        return $this->belongsTo(DiaryEvent::class);
    }
}

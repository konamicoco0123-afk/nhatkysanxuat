<?php

namespace App\Services;

use App\Models\Material;
use App\Models\MaterialBatch;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * @param  array{material_id: int, supplier: string, batch_no: string, expiry_date: string, qty: numeric-string|int|float}  $attributes
     */
    public function receive(array $attributes): MaterialBatch
    {
        return DB::transaction(function () use ($attributes): MaterialBatch {
            $material = Material::query()->findOrFail($attributes['material_id']);
            $quantity = $attributes['qty'];

            $batch = $material->batches()->create([
                'supplier' => $attributes['supplier'],
                'batch_no' => $attributes['batch_no'],
                'expiry_date' => $attributes['expiry_date'],
                'qty_in' => $quantity,
                'qty_remaining' => $quantity,
            ]);

            $batch->stockMovements()->create([
                'type' => 'in',
                'qty' => $quantity,
                'moved_at' => now(),
            ]);

            return $batch;
        });
    }

    public function expiryStatus(MaterialBatch $batch): string
    {
        if ($batch->expiry_date->lt(today())) {
            return 'expired';
        }

        if ($batch->expiry_date->lte(today()->addDays(30))) {
            return 'expiring';
        }

        return 'valid';
    }
}

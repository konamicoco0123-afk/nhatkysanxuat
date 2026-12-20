<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\Farm;
use App\Models\HarvestLot;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_audited_models_log_creation_and_record_changes(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $this->actingAs($officer);

        $farm = Farm::create(['name' => 'Nông hộ kiểm toán']);
        $plot = $farm->plots()->create(['name' => 'Thửa kiểm toán', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Rau kiểm toán']);
        $season = $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => today()->toDateString(),
        ]);
        $material = Material::create([
            'name' => 'Thuốc kiểm toán',
            'type' => 'pesticide',
            'unit' => 'lít',
            'phi_days' => 3,
            'is_allowed' => true,
        ]);
        $batch = MaterialBatch::create([
            'material_id' => $material->id,
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'AUDIT-001',
            'expiry_date' => today()->addYear()->toDateString(),
            'qty_in' => '10.000',
            'qty_remaining' => '10.000',
        ]);
        $event = $season->diaryEvents()->create([
            'user_id' => $officer->id,
            'type' => 'sowing',
            'event_at' => now(),
            'note' => 'Ghi nhận kiểm toán.',
        ]);
        StockMovement::create([
            'material_batch_id' => $batch->id,
            'type' => 'in',
            'qty' => '10.000',
            'moved_at' => now(),
        ]);
        HarvestLot::create([
            'season_id' => $season->id,
            'lot_code' => 'LOT-AUDIT-001',
            'harvested_at' => now(),
            'quantity_kg' => '5.000',
        ]);

        $this->assertSame([
            'crops',
            'diary_events',
            'farms',
            'harvest_lots',
            'material_batches',
            'materials',
            'plots',
            'seasons',
            'stock_movements',
        ], AuditLog::query()->where('action', 'created')->orderBy('table_name')->pluck('table_name')->all());

        $material->update(['name' => 'Thuốc đã cập nhật']);
        $updatedLog = AuditLog::query()
            ->where('table_name', 'materials')
            ->where('record_id', $material->id)
            ->where('action', 'updated')
            ->firstOrFail();

        $this->assertSame('Thuốc kiểm toán', $updatedLog->old_values['name']);
        $this->assertSame('Thuốc đã cập nhật', $updatedLog->new_values['name']);

        $event->delete();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $officer->id,
            'table_name' => 'diary_events',
            'record_id' => $event->id,
            'action' => 'deleted',
        ]);
    }
}

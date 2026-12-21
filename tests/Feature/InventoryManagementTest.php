<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\DiaryEvent;
use App\Models\Farm;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Plot;
use App\Models\Season;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\InventoryService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_receiving_material_creates_batch_and_incoming_movement(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $material = $this->createMaterial();

        $response = $this->actingAs($officer)
            ->post(route('officer.inventory.store'), [
                'material_id' => $material->id,
                'supplier' => 'Nhà cung cấp An Phú',
                'batch_no' => 'PHAN-2026-001',
                'expiry_date' => today()->addYear()->toDateString(),
                'qty' => '120.500',
            ]);

        $batch = MaterialBatch::query()->where('batch_no', 'PHAN-2026-001')->firstOrFail();
        $response->assertRedirect(route('officer.inventory.materials.show', $material))
            ->assertSessionHas('success', 'Đã nhập kho và ghi nhận phiếu nhập.');

        $this->assertSame('120.500', $batch->qty_in);
        $this->assertSame('120.500', $batch->qty_remaining);
        $this->assertDatabaseHas('stock_movements', [
            'material_batch_id' => $batch->id,
            'type' => 'in',
            'qty' => '120.500',
        ]);
    }

    public function test_officer_cannot_receive_duplicate_material_batch(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $material = $this->createMaterial();
        MaterialBatch::create([
            'material_id' => $material->id,
            'supplier' => 'Nhà cung cấp cũ',
            'batch_no' => 'TRUNG-001',
            'expiry_date' => today()->addYear()->toDateString(),
            'qty_in' => 10,
            'qty_remaining' => 10,
        ]);

        $response = $this->actingAs($officer)
            ->from(route('officer.inventory.receive'))
            ->post(route('officer.inventory.store'), [
                'material_id' => $material->id,
                'supplier' => 'Nhà cung cấp mới',
                'batch_no' => 'TRUNG-001',
                'expiry_date' => today()->addYear()->toDateString(),
                'qty' => 15,
            ]);

        $response->assertRedirect(route('officer.inventory.receive'))
            ->assertSessionHasErrors([
                'batch_no' => 'Mã lô này đã tồn tại cho vật tư được chọn.',
            ]);
        $this->assertDatabaseCount('material_batches', 1);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_officer_cannot_receive_expired_material_batch(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $material = $this->createMaterial();

        $response = $this->actingAs($officer)
            ->from(route('officer.inventory.receive'))
            ->post(route('officer.inventory.store'), [
                'material_id' => $material->id,
                'supplier' => 'Nhà cung cấp',
                'batch_no' => 'HET-HAN-001',
                'expiry_date' => today()->subDay()->toDateString(),
                'qty' => 10,
            ]);

        $response->assertRedirect(route('officer.inventory.receive'))
            ->assertSessionHasErrors([
                'expiry_date' => 'Hạn sử dụng phải từ hôm nay trở đi.',
            ]);
        $this->assertDatabaseCount('material_batches', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_officer_cannot_receive_quantity_with_more_than_three_decimal_places(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $material = $this->createMaterial();

        $response = $this->actingAs($officer)
            ->from(route('officer.inventory.receive'))
            ->post(route('officer.inventory.store'), [
                'material_id' => $material->id,
                'supplier' => 'Nhà cung cấp',
                'batch_no' => 'SAI-SO-LUONG-001',
                'expiry_date' => today()->addYear()->toDateString(),
                'qty' => '1.2345',
            ]);

        $response->assertRedirect(route('officer.inventory.receive'))
            ->assertSessionHasErrors([
                'qty' => 'Số lượng chỉ được có tối đa 3 chữ số thập phân.',
            ]);
        $this->assertDatabaseCount('material_batches', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_inventory_shows_low_stock_and_expiry_warnings_and_batch_status(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 20)->startOfDay());
        $officer = User::factory()->create(['role' => 'officer']);
        $lowStock = $this->createMaterial('Phân tồn thấp');
        $expired = $this->createMaterial('Thuốc hết hạn', 'pesticide');
        $soonToExpire = $this->createMaterial('Phân sắp hết hạn');
        $expiredOnly = $this->createMaterial('Vật tư chỉ có lô hết hạn');

        $expiredBatch = $this->createBatch($expired, 'LO-HET-HAN', '2026-12-19', 5);
        $soonBatch = $this->createBatch($soonToExpire, 'LO-SAP-HET-HAN', '2027-01-05', 8);
        $this->createBatch($lowStock, 'LO-TON-THAP', '2027-12-20', 4);
        $this->createBatch($expiredOnly, 'LO-CHI-HET-HAN', '2026-12-19', 50);

        $this->actingAs($officer)
            ->get(route('officer.inventory.index'))
            ->assertOk()
            ->assertSee('Cảnh báo tồn kho thấp')
            ->assertSee('Phân tồn thấp')
            ->assertSee('Vật tư chỉ có lô hết hạn')
            ->assertSee('còn 0,000 kg')
            ->assertDontSee('50,000 kg')
            ->assertSee('Cảnh báo hạn sử dụng')
            ->assertSee('Đã hết hạn')
            ->assertSee('Sắp hết hạn');

        $this->get(route('officer.inventory.materials.show', $soonToExpire))
            ->assertOk()
            ->assertSee('LO-SAP-HET-HAN')
            ->assertSee('Sắp hết hạn');

        $this->assertSame('expired', app(InventoryService::class)->expiryStatus($expiredBatch));
        $this->assertSame('expiring', app(InventoryService::class)->expiryStatus($soonBatch));
    }

    public function test_inventory_expiry_alerts_are_paginated(): void
    {
        $this->travelTo('2026-12-20 12:00:00');
        $officer = User::factory()->create(['role' => 'officer']);
        $material = $this->createMaterial('Vật tư phân trang');

        foreach (range(1, 16) as $number) {
            $this->createBatch($material, sprintf('EXPIRY-%02d', $number), '2026-12-25', 1);
        }

        $this->actingAs($officer)
            ->get(route('officer.inventory.index'))
            ->assertOk()
            ->assertSee('expiry_page=2');

        $this->get(route('officer.inventory.index', ['expiry_page' => 2]))
            ->assertOk()
            ->assertSee('EXPIRY-16')
            ->assertDontSee('EXPIRY-01');
    }

    public function test_review_alerts_show_only_positive_stock_expiring_within_30_days(): void
    {
        $this->travelTo('2026-12-20 12:00:00');
        $officer = User::factory()->create(['role' => 'officer']);
        $material = $this->createMaterial('Vật tư cảnh báo hạn');
        $this->createBatch($material, 'ALERT-TODAY', '2026-12-20', 1);
        $this->createBatch($material, 'ALERT-30-DAY', '2027-01-19', 1);
        $this->createBatch($material, 'ALERT-EXPIRED', '2026-12-19', 1);
        $this->createBatch($material, 'ALERT-31-DAY', '2027-01-20', 1);
        $this->createBatch($material, 'ALERT-ZERO-STOCK', '2026-12-20', 0);

        foreach (range(1, 17) as $number) {
            $this->createBatch($material, sprintf('ALERT-PAGE-%02d', $number), '2026-12-25', 1);
        }

        $response = $this->actingAs($officer)
            ->get(route('review.alerts.index'));

        $response->assertOk()
            ->assertSee('Lô vật tư sắp hết hạn (30 ngày tới)')
            ->assertSee('ALERT-TODAY')
            ->assertSee('ALERT-EXPIRED')
            ->assertDontSee('ALERT-31-DAY')
            ->assertDontSee('ALERT-ZERO-STOCK')
            ->assertSee('expiring_page=2')
            ->assertViewHas('expiringBatches', function ($batches): bool {
                $this->assertSame(19, $batches->total());
                $this->assertSame('expiring_page', $batches->getPageName());

                return true;
            });

        $this->get(route('review.alerts.index', ['expiring_page' => 2]))
            ->assertOk()
            ->assertSee('ALERT-30-DAY');
    }

    public function test_inventory_movements_page_shows_incoming_and_diary_linked_outgoing_stock(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $farm = Farm::create(['name' => 'Nông hộ nhật ký']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $farm->id]);
        $plot = Plot::create(['farm_id' => $farm->id, 'name' => 'Thửa nhật ký', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Cà chua']);
        $season = Season::create([
            'plot_id' => $plot->id,
            'crop_id' => $crop->id,
            'started_at' => today()->subMonth()->toDateString(),
            'status' => 'active',
        ]);
        $event = DiaryEvent::create([
            'season_id' => $season->id,
            'user_id' => $farmer->id,
            'type' => 'fertilizing',
            'event_at' => now(),
        ]);
        $material = $this->createMaterial();
        $batch = $this->createBatch($material, 'PHAN-NHAT-KY', today()->addYear()->toDateString(), 10);
        $batch->stockMovements()->createMany([
            ['type' => 'in', 'qty' => 10, 'moved_at' => now()],
            ['type' => 'out', 'qty' => 2, 'moved_at' => now(), 'diary_event_id' => $event->id],
        ]);

        $this->actingAs($officer)
            ->get(route('officer.inventory.movements'))
            ->assertOk()
            ->assertSee('Nhập kho')
            ->assertSee('Xuất kho')
            ->assertSee('PHAN-NHAT-KY')
            ->assertSee('Nhật ký #'.$event->id);
    }

    public function test_only_officers_can_access_inventory_routes(): void
    {
        $inspector = User::factory()->create(['role' => 'inspector']);
        $farmer = User::factory()->create(['role' => 'farmer']);
        $material = $this->createMaterial();

        $this->actingAs($inspector)
            ->get(route('officer.inventory.index'))
            ->assertForbidden();

        $this->actingAs($farmer)
            ->post(route('officer.inventory.store'), [
                'material_id' => $material->id,
                'supplier' => 'Nhà cung cấp',
                'batch_no' => 'KHONG-DUOC-PHEP',
                'expiry_date' => today()->addYear()->toDateString(),
                'qty' => 10,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('material_batches', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_seeding_creates_opening_stock_movements_without_resetting_existing_balances(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = MaterialBatch::query()->where('batch_no', 'DEMO-01-01')->firstOrFail();
        $batch->update(['qty_remaining' => 12]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('12.000', $batch->fresh()->qty_remaining);
        $this->assertSame(16, StockMovement::query()->where('type', 'in')->count());
        $this->assertSame(4, StockMovement::query()->where('type', 'out')->count());
        $this->assertDatabaseHas('stock_movements', [
            'material_batch_id' => $batch->id,
            'type' => 'in',
            'qty' => '150.000',
        ]);
    }

    private function createMaterial(string $name = 'Phân bón thử nghiệm', string $type = 'fertilizer'): Material
    {
        return Material::create([
            'name' => $name,
            'type' => $type,
            'unit' => 'kg',
            'is_allowed' => true,
        ]);
    }

    private function createBatch(Material $material, string $batchNo, string $expiryDate, int $quantity): MaterialBatch
    {
        return MaterialBatch::create([
            'material_id' => $material->id,
            'supplier' => 'Nhà cung cấp thử nghiệm',
            'batch_no' => $batchNo,
            'expiry_date' => $expiryDate,
            'qty_in' => $quantity,
            'qty_remaining' => $quantity,
        ]);
    }
}

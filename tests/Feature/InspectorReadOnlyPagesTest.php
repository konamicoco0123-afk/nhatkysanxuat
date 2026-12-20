<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\Farm;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Plot;
use App\Models\Season;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectorReadOnlyPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_and_inspector_can_view_review_pages_but_farmer_cannot(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $inspector = User::factory()->create(['role' => 'inspector']);
        $farmer = User::factory()->create(['role' => 'farmer']);
        $reviewRoutes = [
            'review.seasons.index',
            'review.alerts.index',
            'review.audit-logs.index',
        ];

        foreach ([$officer, $inspector] as $reviewer) {
            $this->actingAs($reviewer);

            foreach ($reviewRoutes as $routeName) {
                $this->get(route($routeName))->assertOk();
            }
        }

        $this->actingAs($farmer);

        foreach ($reviewRoutes as $routeName) {
            $this->get(route($routeName))->assertForbidden();
        }
    }

    public function test_review_pages_require_authentication(): void
    {
        $this->get(route('review.alerts.index'))
            ->assertRedirect(route('login'));
    }

    public function test_season_filters_and_read_only_timeline_show_matching_farm_records(): void
    {
        $farm = $this->createFarm('Nông hộ Mùa Xanh');
        $otherFarm = $this->createFarm('Nông hộ Bên Kia');
        $farmer = User::factory()->create([
            'role' => 'farmer',
            'farm_id' => $farm->id,
        ]);
        $crop = Crop::create(['name' => 'Rau cải xanh']);
        $otherCrop = Crop::create(['name' => 'Cà chua']);
        $plot = $farm->plots()->create(['name' => 'Thửa A', 'area_m2' => 1000]);
        $otherPlot = $otherFarm->plots()->create(['name' => 'Thửa B', 'area_m2' => 1500]);
        $season = $this->createSeason($plot, $crop, 'active');
        $this->createSeason($otherPlot, $otherCrop, 'closed');
        $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'sowing',
            'event_at' => '2026-01-03 08:00:00',
            'note' => 'Ghi nhận xuống giống rau xanh',
        ]);
        $harvestLot = $season->harvestLots()->create([
            'lot_code' => 'LOT-20260120-AB12',
            'harvested_at' => '2026-01-20 09:00:00',
            'quantity_kg' => 12.5,
        ]);
        $officer = User::factory()->create(['role' => 'officer']);

        $this->actingAs($officer)
            ->get(route('review.seasons.index', [
                'farm_id' => $farm->id,
                'crop_id' => $crop->id,
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertSee('Nông hộ Mùa Xanh')
            ->assertSee('Rau cải xanh')
            ->assertDontSee('Thửa B');

        $this->get(route('review.seasons.show', $season))
            ->assertOk()
            ->assertSee('Ghi nhận xuống giống rau xanh')
            ->assertSee($harvestLot->lot_code)
            ->assertSee('Chế độ chỉ xem')
            ->assertDontSee('Sửa')
            ->assertDontSee('Xóa');

        $this->post(route('review.seasons.index'))->assertStatus(405);
    }

    public function test_review_timeline_handles_diary_events_with_a_deleted_actor(): void
    {
        $farm = $this->createFarm('Nông hộ người ghi đã xóa');
        $farmer = User::factory()->create([
            'role' => 'farmer',
            'farm_id' => $farm->id,
        ]);
        $plot = $farm->plots()->create(['name' => 'Thửa có nhật ký cũ', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Rau có nhật ký cũ']);
        $season = $this->createSeason($plot, $crop, 'active');
        $event = $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'sowing',
            'event_at' => '2026-01-03 08:00:00',
            'note' => 'Nhật ký vẫn được bảo toàn.',
        ]);
        $farmer->delete();
        $inspector = User::factory()->create(['role' => 'inspector']);

        $this->actingAs($inspector)
            ->get(route('review.seasons.show', $season))
            ->assertOk()
            ->assertSee('Ghi bởi Tài khoản đã xóa')
            ->assertSee('Nhật ký vẫn được bảo toàn.');

        $this->assertDatabaseHas('diary_events', [
            'id' => $event->id,
            'user_id' => null,
        ]);
    }

    public function test_alerts_list_expired_batches_low_stock_and_events_using_disallowed_materials(): void
    {
        $this->travelTo('2026-12-20 12:00:00');
        $farm = $this->createFarm('Nông hộ Kiểm tra');
        $farmer = User::factory()->create([
            'role' => 'farmer',
            'farm_id' => $farm->id,
        ]);
        $plot = $farm->plots()->create(['name' => 'Thửa kiểm tra', 'area_m2' => 900]);
        $crop = Crop::create(['name' => 'Dưa leo']);
        $season = $this->createSeason($plot, $crop, 'active');
        $expiredMaterial = $this->createMaterial('Thuốc hết hạn', 'pesticide');
        $this->createBatch($expiredMaterial, 'EXP-001', '2026-12-19', 5);
        $expiredOnlyMaterial = $this->createMaterial('Vật tư chỉ còn lô hết hạn', 'fertilizer');
        $this->createBatch($expiredOnlyMaterial, 'EXP-ONLY-001', '2026-12-19', 50);
        $todayMaterial = $this->createMaterial('Vật tư hết hạn hôm nay', 'fertilizer');
        $this->createBatch($todayMaterial, 'TODAY-001', '2026-12-20', 8);
        $lowStockMaterial = $this->createMaterial('Phân tồn thấp', 'fertilizer');
        $this->createBatch($lowStockMaterial, 'LOW-001', '2027-06-01', 4);
        $this->createBatch($lowStockMaterial, 'LOW-002', '2027-07-01', 5);
        $thresholdMaterial = $this->createMaterial('Vật tư đúng ngưỡng', 'fertilizer');
        $this->createBatch($thresholdMaterial, 'TEN-001', '2027-08-01', 10);
        $disallowedMaterial = $this->createMaterial('Thuốc đã ngừng cho phép', 'pesticide', false);
        $disallowedBatch = $this->createBatch($disallowedMaterial, 'BAN-001', '2027-09-01', 20);
        $allowedMaterial = $this->createMaterial('Thuốc còn được phép', 'pesticide');
        $allowedBatch = $this->createBatch($allowedMaterial, 'OK-001', '2027-09-01', 20);
        $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'spraying',
            'event_at' => '2026-12-01 08:00:00',
            'material_batch_id' => $disallowedBatch->id,
            'quantity' => 1,
            'note' => 'Sự kiện dùng thuốc không còn được phép',
        ]);
        $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'spraying',
            'event_at' => '2026-12-02 08:00:00',
            'material_batch_id' => $allowedBatch->id,
            'quantity' => 1,
            'note' => 'Sự kiện dùng thuốc vẫn được phép',
        ]);
        $inspector = User::factory()->create(['role' => 'inspector']);

        $this->actingAs($inspector)
            ->get(route('review.alerts.index'))
            ->assertOk()
            ->assertSee('EXP-001')
            ->assertDontSee('TODAY-001')
            ->assertSee('Phân tồn thấp')
            ->assertSee('9,000')
            ->assertSee('0,000 kg')
            ->assertDontSee('Vật tư đúng ngưỡng')
            ->assertSee('Sự kiện dùng thuốc không còn được phép')
            ->assertDontSee('Sự kiện dùng thuốc vẫn được phép');
    }

    public function test_audit_log_filters_by_table_and_actor_and_escapes_snapshot_values(): void
    {
        $officer = User::factory()->create([
            'name' => 'Cán bộ ghi nhật ký',
            'role' => 'officer',
        ]);
        $inspector = User::factory()->create([
            'name' => 'Kiểm định viên khác',
            'role' => 'inspector',
        ]);
        AuditLog::create([
            'user_id' => $officer->id,
            'table_name' => 'diary_events',
            'record_id' => 101,
            'action' => 'updated',
            'old_values' => ['note' => 'Ghi chú cũ'],
            'new_values' => ['note' => '<script>alert(1)</script>'],
            'created_at' => '2026-12-19 10:00:00',
        ]);
        AuditLog::create([
            'user_id' => $inspector->id,
            'table_name' => 'seasons',
            'record_id' => 202,
            'action' => 'created',
            'new_values' => ['status' => 'active'],
            'created_at' => '2026-12-19 11:00:00',
        ]);

        $this->actingAs($officer)
            ->get(route('review.audit-logs.index', [
                'table_name' => 'diary_events',
                'user_id' => $officer->id,
            ]))
            ->assertOk()
            ->assertSee('Cán bộ ghi nhật ký')
            ->assertSee('#101')
            ->assertSee('Mùa vụ')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('#202')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get(route('review.audit-logs.index', ['table_name' => 'diary_events OR 1=1']))
            ->assertRedirect()
            ->assertSessionHasErrors('table_name');
    }

    private function createFarm(string $name): Farm
    {
        return Farm::create(['name' => $name]);
    }

    private function createSeason(Plot $plot, Crop $crop, string $status): Season
    {
        return $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => '2026-01-01',
            'status' => $status,
        ]);
    }

    private function createMaterial(string $name, string $type, bool $isAllowed = true): Material
    {
        return Material::create([
            'name' => $name,
            'type' => $type,
            'unit' => 'kg',
            'phi_days' => $type === 'pesticide' ? 7 : null,
            'is_allowed' => $isAllowed,
        ]);
    }

    private function createBatch(Material $material, string $batchNo, string $expiryDate, int $quantity): MaterialBatch
    {
        return $material->batches()->create([
            'supplier' => 'Nhà cung cấp kiểm thử',
            'batch_no' => $batchNo,
            'expiry_date' => $expiryDate,
            'qty_in' => $quantity,
            'qty_remaining' => $quantity,
        ]);
    }
}

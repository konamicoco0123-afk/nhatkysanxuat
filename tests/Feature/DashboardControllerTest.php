<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\Farm;
use App\Models\Material;
use App\Models\Plot;
use App\Models\Season;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_dashboard_shows_only_its_farm_statistics_and_activities(): void
    {
        $this->travelTo('2026-12-21 12:00:00');
        $ownFarm = Farm::create(['name' => 'Nông hộ Mùa Xanh']);
        $otherFarm = Farm::create(['name' => 'Nông hộ Không liên quan']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $ownFarm->id]);
        $ownPlot = $ownFarm->plots()->create(['name' => 'Thửa nhà tôi', 'area_m2' => 1200]);
        $otherPlot = $otherFarm->plots()->create(['name' => 'Thửa nhà khác', 'area_m2' => 2400]);
        $ownCrop = Crop::create(['name' => 'Rau của tôi']);
        $otherCrop = Crop::create(['name' => 'Dưa của hộ khác']);
        $activeSeason = $this->createSeason($ownPlot, $ownCrop, 'active');
        $closedSeason = $this->createSeason($ownPlot, $ownCrop, 'closed');
        $otherSeason = $this->createSeason($otherPlot, $otherCrop, 'active');
        $activeSeason->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'sowing',
            'event_at' => '2026-12-20 08:00:00',
            'note' => 'Hoạt động riêng của nông hộ tôi',
        ]);
        $otherSeason->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'sowing',
            'event_at' => '2026-12-21 09:00:00',
            'note' => 'Hoạt động thuộc hộ khác',
        ]);
        $activeSeason->harvestLots()->create([
            'lot_code' => 'FARM-DASH-OWN-001',
            'harvested_at' => '2026-12-19 09:00:00',
            'quantity_kg' => 10.25,
        ]);
        $closedSeason->harvestLots()->create([
            'lot_code' => 'FARM-DASH-OWN-002',
            'harvested_at' => '2026-12-18 09:00:00',
            'quantity_kg' => 5.25,
        ]);
        $otherSeason->harvestLots()->create([
            'lot_code' => 'FARM-DASH-OTHER-001',
            'harvested_at' => '2026-12-18 09:00:00',
            'quantity_kg' => 900,
        ]);

        $response = $this->actingAs($farmer)->get(route('farmer.dashboard'));

        $response->assertOk()
            ->assertSee('Nông hộ Mùa Xanh')
            ->assertSee('Thửa nhà tôi')
            ->assertSee('Hoạt động riêng của nông hộ tôi')
            ->assertSee('15,500')
            ->assertSee(route('farmer.seasons.show', $activeSeason))
            ->assertDontSee('Nông hộ Không liên quan')
            ->assertDontSee('Thửa nhà khác')
            ->assertDontSee('Dưa của hộ khác')
            ->assertDontSee('Hoạt động thuộc hộ khác')
            ->assertDontSee('900,000');
        $response->assertViewHas('plotCount', 1);
        $response->assertViewHas('activeSeasonCount', 1);
        $response->assertViewHas('closedSeasonCount', 1);
        $response->assertViewHas('harvestStats', fn ($stats): bool => (
            (int) $stats->total_lots === 2 && (float) $stats->total_quantity_kg === 15.5
        ));
    }

    public function test_officer_dashboard_shows_system_totals_harvests_and_inventory_alerts(): void
    {
        $this->travelTo('2026-12-21 12:00:00');
        $farm = Farm::create(['name' => 'Nông hộ Cán bộ']);
        $plot = $farm->plots()->create(['name' => 'Thửa Cán bộ', 'area_m2' => 1500]);
        $crop = Crop::create(['name' => 'Cà chua']);
        $season = $this->createSeason($plot, $crop, 'active');
        $this->createSeason($plot, $crop, 'closed');
        $season->harvestLots()->create([
            'lot_code' => 'OFFICER-DASH-001',
            'harvested_at' => '2026-12-20 09:00:00',
            'quantity_kg' => 12.5,
        ]);

        $lowStock = $this->createMaterial('Phân tồn thấp');
        $lowStock->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'OFF-LOW-001',
            'expiry_date' => '2027-03-01',
            'qty_in' => 9,
            'qty_remaining' => 9,
        ]);
        $atThreshold = $this->createMaterial('Phân đủ tồn');
        $atThreshold->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'OFF-ENOUGH-001',
            'expiry_date' => '2027-03-01',
            'qty_in' => 10,
            'qty_remaining' => 10,
        ]);
        $expiredMaterial = $this->createMaterial('Thuốc hết hạn');
        $expiredMaterial->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'OFF-EXPIRED-001',
            'expiry_date' => '2026-12-20',
            'qty_in' => 3,
            'qty_remaining' => 3,
        ]);
        $upcomingMaterial = $this->createMaterial('Phân sắp hết hạn');
        $upcomingMaterial->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'OFF-SOON-001',
            'expiry_date' => '2027-01-05',
            'qty_in' => 4,
            'qty_remaining' => 4,
        ]);

        $response = $this->actingAs(User::factory()->create(['role' => 'officer']))
            ->get(route('officer.dashboard'));

        $response->assertOk()
            ->assertSee('Phân tồn thấp')
            ->assertSee('Thuốc hết hạn')
            ->assertSee('Phân sắp hết hạn')
            ->assertSee('Cà chua')
            ->assertSee('12,500 kg')
            ->assertSee(route('officer.farms.index'))
            ->assertSee(route('officer.plots.index'))
            ->assertSee(route('officer.crops.index'))
            ->assertSee(route('officer.materials.index'))
            ->assertSee(route('officer.inventory.index'))
            ->assertSee(route('review.alerts.index'))
            ->assertSee(route('review.audit-logs.index'));
        $response->assertViewHas('farmCount', 1);
        $response->assertViewHas('plotCount', 1);
        $response->assertViewHas('activeSeasonCount', 1);
        $response->assertViewHas('lowStockCount', 3);
        $response->assertViewHas('expiredBatchCount', 1);
        $response->assertViewHas('expiringBatchCount', 1);
        $response->assertViewHas('harvestStats', fn ($stats): bool => (
            (int) $stats->total_lots === 1 && (float) $stats->total_quantity_kg === 12.5
        ));
    }

    public function test_officer_dashboard_scales_the_largest_crop_harvest_to_100_percent(): void
    {
        $this->travelTo('2026-12-21 12:00:00');
        $farm = Farm::create(['name' => 'Nông hộ thanh biểu đồ']);
        $plot = $farm->plots()->create(['name' => 'Thửa thanh biểu đồ', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Rau nhỏ']);
        $season = $this->createSeason($plot, $crop, 'active');
        $season->harvestLots()->create([
            'lot_code' => 'OFFICER-DASH-SMALL-001',
            'harvested_at' => '2026-12-20 09:00:00',
            'quantity_kg' => '0.500',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'officer']))
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertSee('style="width: 100.0%"', false);
    }

    public function test_inspector_dashboard_shows_compliance_counts_and_recent_records(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $farm = Farm::create(['name' => 'Nông hộ Kiểm định']);
        $plot = $farm->plots()->create(['name' => 'Thửa Kiểm định', 'area_m2' => 1500]);
        $crop = Crop::create(['name' => 'Ớt chuông']);
        $activeSeason = $this->createSeason($plot, $crop, 'active');
        $closedSeason = $this->createSeason($plot, $crop, 'closed');
        $activeSeason->harvestLots()->create([
            'lot_code' => 'INSPECTOR-DASH-001',
            'harvested_at' => '2026-12-09 09:00:00',
            'quantity_kg' => 15.5,
        ]);

        $expiredMaterial = $this->createMaterial('Vật tư đã hết hạn');
        $expiredMaterial->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'INSP-EXPIRED-001',
            'expiry_date' => '2026-12-09',
            'qty_in' => 2,
            'qty_remaining' => 2,
        ]);
        $lowStock = $this->createMaterial('Vật tư tồn thấp');
        $lowStock->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'INSP-LOW-001',
            'expiry_date' => '2027-03-01',
            'qty_in' => 3,
            'qty_remaining' => 3,
        ]);
        $disallowedMaterial = $this->createMaterial('Thuốc không còn được phép', false);
        $disallowedBatch = $disallowedMaterial->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'INSP-BANNED-001',
            'expiry_date' => '2027-03-01',
            'qty_in' => 20,
            'qty_remaining' => 20,
        ]);
        $activeSeason->diaryEvents()->create([
            'user_id' => null,
            'type' => 'spraying',
            'event_at' => '2026-12-09 08:00:00',
            'material_batch_id' => $disallowedBatch->id,
            'note' => 'Sự kiện vật tư không được phép',
        ]);

        $this->travelTo('2026-12-21 12:00:00');
        $recentAuditCountBeforeSamples = AuditLog::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->count();
        AuditLog::create([
            'table_name' => 'seasons',
            'record_id' => $closedSeason->id,
            'action' => 'updated',
            'new_values' => ['status' => 'closed'],
            'created_at' => now()->subHour(),
        ]);
        AuditLog::create([
            'table_name' => 'seasons',
            'record_id' => $closedSeason->id,
            'action' => 'created',
            'new_values' => ['status' => 'active'],
            'created_at' => now()->subDays(8),
        ]);

        $response = $this->actingAs(User::factory()->create(['role' => 'inspector']))
            ->get(route('inspector.dashboard'));

        $response->assertOk()
            ->assertSee('Tài khoản đã xóa')
            ->assertSee('Ớt chuông')
            ->assertSee('Nông hộ Kiểm định')
            ->assertSee(route('review.seasons.show', $activeSeason))
            ->assertSee(route('review.audit-logs.index'));
        $response->assertViewHas('seasonStats', fn ($stats): bool => (
            (int) $stats->total_seasons === 2
            && (int) $stats->active_seasons === 1
            && (int) $stats->closed_seasons === 1
        ));
        $response->assertViewHas('harvestStats', fn ($stats): bool => (
            (int) $stats->total_lots === 1 && (float) $stats->total_quantity_kg === 15.5
        ));
        $response->assertViewHas('expiredBatchCount', 1);
        $response->assertViewHas('lowStockCount', 2);
        $response->assertViewHas('disallowedEventCount', 1);
        $response->assertViewHas('recentAuditCount', $recentAuditCountBeforeSamples + 1);
    }

    private function createSeason(Plot $plot, Crop $crop, string $status): Season
    {
        return $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => today()->toDateString(),
            'ended_at' => $status === 'closed' ? today()->toDateString() : null,
            'status' => $status,
        ]);
    }

    private function createMaterial(string $name, bool $isAllowed = true): Material
    {
        return Material::create([
            'name' => $name,
            'type' => 'fertilizer',
            'unit' => 'kg',
            'is_allowed' => $isAllowed,
        ]);
    }
}

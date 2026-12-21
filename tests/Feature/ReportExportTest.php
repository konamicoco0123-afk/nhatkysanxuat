<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\Farm;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Plot;
use App\Models\Season;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_can_print_only_a_season_from_their_own_farm(): void
    {
        $ownFarm = Farm::create([
            'name' => 'Nông hộ Mùa Xanh',
            'address' => 'Xã An Bình',
        ]);
        $otherFarm = Farm::create(['name' => 'Nông hộ bên cạnh']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $ownFarm->id]);
        $ownPlot = $ownFarm->plots()->create([
            'name' => 'Thửa số 1',
            'area_m2' => 1250,
            'location' => 'Khu A',
        ]);
        $otherPlot = $otherFarm->plots()->create(['name' => 'Thửa riêng tư', 'area_m2' => 900]);
        $crop = Crop::create(['name' => 'Rau cải']);
        $ownSeason = $this->createSeason($ownPlot, $crop);
        $otherSeason = $this->createSeason($otherPlot, $crop);
        $ownSeason->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'sowing',
            'event_at' => '2026-01-02 08:00:00',
            'note' => 'Xuống giống đợt đầu',
        ]);
        $ownSeason->harvestLots()->create([
            'lot_code' => 'REPORT-OWN-001',
            'harvested_at' => '2026-03-01 09:00:00',
            'quantity_kg' => 12.5,
        ]);

        $this->actingAs($farmer)
            ->get(route('farmer.seasons.report', $ownSeason))
            ->assertOk()
            ->assertSee('Sổ nhật ký sản xuất điện tử')
            ->assertSee('Nông hộ Mùa Xanh')
            ->assertSee('Thửa số 1')
            ->assertSee('1.250,00 m²')
            ->assertSee('Khu A')
            ->assertSee('Rau cải')
            ->assertSee('Xuống giống đợt đầu')
            ->assertSee('REPORT-OWN-001')
            ->assertSee('12,500 kg')
            ->assertDontSee('Thửa riêng tư');

        $this->get(route('farmer.seasons.report', $otherSeason))
            ->assertNotFound();
    }

    public function test_officer_and_inspector_can_print_any_season_with_deleted_actor_fallback(): void
    {
        $farm = Farm::create(['name' => 'Nông hộ cần kiểm tra']);
        $plot = $farm->plots()->create(['name' => 'Thửa kiểm tra', 'area_m2' => 800]);
        $crop = Crop::create(['name' => 'Cà chua']);
        $season = $this->createSeason($plot, $crop);
        $deletedActor = User::factory()->create(['role' => 'farmer', 'farm_id' => $farm->id]);
        $season->diaryEvents()->create([
            'user_id' => $deletedActor->id,
            'type' => 'fertilizing',
            'event_at' => '2026-02-10 10:00:00',
            'quantity' => 2.5,
            'note' => 'Bón phân lần một',
        ]);
        $deletedActor->delete();

        foreach (['officer', 'inspector'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('review.seasons.report', $season))
                ->assertOk()
                ->assertSee('Nông hộ cần kiểm tra')
                ->assertSee('Bón phân lần một')
                ->assertSee('Tài khoản đã xóa');
        }
    }

    public function test_only_officers_can_download_stock_and_movement_csv_reports(): void
    {
        foreach (['farmer', 'inspector'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user);

            $this->get(route('officer.inventory.export-stock'))->assertForbidden();
            $this->get(route('officer.inventory.export-movements'))->assertForbidden();
        }

        $officer = User::factory()->create(['role' => 'officer']);

        $this->actingAs($officer)
            ->get(route('officer.inventory.export-stock'))
            ->assertOk()
            ->assertDownload('ton-kho-vat-tu-'.now()->format('Ymd').'.csv');

        $this->get(route('officer.inventory.export-movements'))
            ->assertOk()
            ->assertDownload('lich-su-kho-'.now()->format('Ymd').'.csv');
    }

    public function test_csv_exports_include_utf8_bom_real_inventory_data_and_formula_protection(): void
    {
        $this->travelTo('2026-12-21 12:00:00');
        $material = Material::create([
            'name' => '=1+1',
            'type' => 'pesticide',
            'active_ingredient' => '+SUM(1,1)',
            'unit' => 'lít',
            'phi_days' => 14,
            'is_allowed' => true,
        ]);
        $expiredBatch = $this->createBatch($material, 'BATCH-EXPIRED', '2026-12-20', 3);
        $validBatch = $this->createBatch($material, 'BATCH-VALID', '2027-01-20', 4);
        $farm = Farm::create(['name' => 'Nông hộ xuất kho']);
        $plot = $farm->plots()->create(['name' => 'Thửa xuất kho', 'area_m2' => 500]);
        $crop = Crop::create(['name' => 'Ớt']);
        $season = $this->createSeason($plot, $crop);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $farm->id]);
        $event = $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'spraying',
            'event_at' => '2026-12-20 08:00:00',
            'material_batch_id' => $validBatch->id,
            'quantity' => 1,
        ]);
        StockMovement::create([
            'material_batch_id' => $validBatch->id,
            'type' => 'out',
            'qty' => 1.25,
            'moved_at' => '2026-12-20 08:00:00',
            'diary_event_id' => $event->id,
        ]);
        StockMovement::create([
            'material_batch_id' => $expiredBatch->id,
            'type' => 'in',
            'qty' => 3,
            'moved_at' => '2026-12-19 08:00:00',
        ]);
        $officer = User::factory()->create(['role' => 'officer']);

        $stockResponse = $this->actingAs($officer)->get(route('officer.inventory.export-stock'));

        $stockResponse->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload('ton-kho-vat-tu-20261221.csv');
        $stockCsv = $stockResponse->streamedContent();
        $this->assertSame("\xEF\xBB\xBF", substr($stockCsv, 0, 3));
        $stockRows = $this->parseCsv($stockCsv);
        $this->assertSame('Tên vật tư', $stockRows[0][0]);
        $this->assertSame('Tổng tồn vật tư (mọi lô)', $stockRows[0][8]);
        $this->assertSame("'=1+1", $stockRows[1][0]);
        $this->assertSame("'+SUM(1,1)", $stockRows[1][2]);
        $this->assertSame('0.000', $stockRows[1][7]);
        $this->assertSame('7.000', $stockRows[1][8]);
        $this->assertSame('4.000', $stockRows[2][7]);

        $movementResponse = $this->get(route('officer.inventory.export-movements'));

        $movementResponse->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload('lich-su-kho-20261221.csv');
        $movementCsv = $movementResponse->streamedContent();
        $this->assertSame("\xEF\xBB\xBF", substr($movementCsv, 0, 3));
        $movementRows = $this->parseCsv($movementCsv);
        $this->assertSame('Thời điểm', $movementRows[0][0]);
        $this->assertSame("'=1+1", $movementRows[1][1]);
        $this->assertSame('Xuất', $movementRows[1][3]);
        $this->assertSame('#'.$event->id, $movementRows[1][6]);
    }

    private function createSeason(Plot $plot, Crop $crop): Season
    {
        return $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => '2026-01-01',
            'status' => 'active',
        ]);
    }

    private function createBatch(Material $material, string $batchNo, string $expiryDate, int $quantity): MaterialBatch
    {
        return $material->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => $batchNo,
            'expiry_date' => $expiryDate,
            'qty_in' => $quantity,
            'qty_remaining' => $quantity,
        ]);
    }

    /**
     * @return list<list<string|null>>
     */
    private function parseCsv(string $csv): array
    {
        $lines = array_filter(explode("\n", substr($csv, 3)));

        return array_map(static fn (string $line): array => str_getcsv($line), array_values($lines));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\DiaryEvent;
use App\Models\Farm;
use App\Models\HarvestLot;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Season;
use App\Models\User;
use App\Services\HarvestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HarvestTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_harvest_uses_the_latest_per_spray_withholding_end_date(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 5)->setTime(12, 0));
        [$farmer, $season] = $this->createFarmerSeason();
        $fourteenDayBatch = $this->createBatch('pesticide', 'Thuốc PHI 14 ngày', 14);
        $threeDayBatch = $this->createBatch('pesticide', 'Thuốc PHI 3 ngày', 3);
        $this->createSprayingEvent($season, $farmer, $fourteenDayBatch, '2026-12-01 09:00:00');
        $this->createSprayingEvent($season, $farmer, $threeDayBatch, '2026-12-20 09:00:00');

        $period = app(HarvestService::class)->withholdingPeriod($season);
        $this->assertSame('2026-12-20', $period['last_sprayed_at']->toDateString());
        $this->assertSame('2026-12-23', $period['required_date']->toDateString());
        $this->assertSame(3, $period['phi_days']);
        $this->assertSame('Thuốc PHI 3 ngày', $period['material_name']);

        $this->actingAs($farmer)
            ->from(route('farmer.seasons.harvest-lots.create', $season))
            ->post(route('farmer.seasons.harvest-lots.store', $season), [
                'harvested_at' => '2026-12-22 10:00:00',
                'quantity_kg' => '25.500',
            ])
            ->assertRedirect(route('farmer.seasons.harvest-lots.create', $season))
            ->assertSessionHasErrors([
                'harvested_at' => 'Còn 1 ngày mới hết thời gian cách ly của thuốc Thuốc PHI 3 ngày.',
            ]);

        $this->assertDatabaseCount('harvest_lots', 0);

        $this->post(route('farmer.seasons.harvest-lots.store', $season), [
            'harvested_at' => '2026-12-23 10:00:00',
            'quantity_kg' => '25.500',
        ])
            ->assertRedirect(route('farmer.seasons.harvest-lots.show', [
                $season,
                HarvestLot::query()->where('season_id', $season->id)->firstOrFail(),
            ]))
            ->assertSessionHas('success', 'Đã tạo lô thu hoạch và mã truy xuất.');

        $this->assertDatabaseHas('harvest_lots', [
            'season_id' => $season->id,
            'harvested_at' => '2026-12-23 10:00:00',
            'quantity_kg' => '25.500',
        ]);
    }

    public function test_farmer_can_create_harvest_lot_with_unique_code_and_qr_label(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 20)->setTime(12, 0));
        [$farmer, $season] = $this->createFarmerSeason();
        $batch = $this->createBatch('pesticide', 'Thuốc PHI 7 ngày', 7);
        $this->createSprayingEvent($season, $farmer, $batch, '2026-12-10 09:00:00');
        HarvestLot::create([
            'season_id' => $season->id,
            'lot_code' => 'LOT-20261220-AAAA',
            'harvested_at' => '2026-12-20 08:00:00',
            'quantity_kg' => 1,
        ]);
        try {
            $this->actingAs($farmer)
                ->get(route('farmer.seasons.harvest-lots.create', $season))
                ->assertOk()
                ->assertSee('Thời gian cách ly của thuốc Thuốc PHI 7 ngày: 7 ngày.');

            $lotCodeSuffixes = ['AAAA', 'AB12'];
            Str::createRandomStringsUsing(function (int $length) use (&$lotCodeSuffixes): string {
                if ($length === 4 && $lotCodeSuffixes !== []) {
                    return array_shift($lotCodeSuffixes);
                }

                return substr(str_shuffle(str_repeat('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ', $length)), 0, $length);
            });
            $response = $this->post(route('farmer.seasons.harvest-lots.store', $season), [
                'harvested_at' => '2026-12-20 10:00:00',
                'quantity_kg' => '25.500',
            ]);
            $response->assertSessionHasNoErrors();
            $response->assertSessionHas('success', 'Đã tạo lô thu hoạch và mã truy xuất.');
            $this->assertDatabaseCount('harvest_lots', 2);
            $this->assertSame(
                'LOT-20261220-AB12',
                HarvestLot::query()->latest('id')->value('lot_code'),
            );
        } finally {
            Str::createRandomStringsNormally();
        }

        $harvestLot = HarvestLot::query()->where('lot_code', 'LOT-20261220-AB12')->firstOrFail();
        $response->assertRedirect(route('farmer.seasons.harvest-lots.show', [$season, $harvestLot]))
            ->assertSessionHas('success', 'Đã tạo lô thu hoạch và mã truy xuất.');

        $this->assertSame('25.500', $harvestLot->quantity_kg);

        $this->get(route('farmer.seasons.harvest-lots.show', [$season, $harvestLot]))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee(route('trace.show', ['lotCode' => $harvestLot->lot_code]))
            ->assertSee('In nhãn');
    }

    public function test_public_trace_page_shows_product_history_without_personal_contact_details(): void
    {
        $farm = Farm::create([
            'name' => 'Nông hộ Mùa Vàng',
            'address' => 'Địa chỉ không công khai',
            'phone' => '0901234567',
        ]);
        $farmer = User::factory()->create([
            'name' => 'Tên nông dân riêng tư',
            'email' => 'nongdan@example.test',
            'role' => 'farmer',
            'farm_id' => $farm->id,
        ]);
        $plot = $farm->plots()->create([
            'name' => 'Thửa Rau A',
            'area_m2' => 1000,
            'location' => 'Khu sản xuất 1',
        ]);
        $crop = Crop::create(['name' => 'Rau cải xanh']);
        $season = $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => '2026-10-01',
            'status' => 'closed',
        ]);
        $fertilizerBatch = $this->createBatch('fertilizer', 'Phân hữu cơ mẫu', null);
        $pesticideBatch = $this->createBatch('pesticide', 'Thuốc sinh học mẫu', 7);
        $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'sowing',
            'event_at' => '2026-10-01 08:00:00',
        ]);
        $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'fertilizing',
            'event_at' => '2026-10-04 09:00:00',
            'material_batch_id' => $fertilizerBatch->id,
            'quantity' => '2.500',
        ]);
        $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'spraying',
            'event_at' => '2026-10-05 10:00:00',
            'material_batch_id' => $pesticideBatch->id,
            'quantity' => '0.750',
        ]);
        $harvestLot = $season->harvestLots()->create([
            'lot_code' => 'LOT-20261020-Z9X8',
            'harvested_at' => '2026-10-20 11:00:00',
            'quantity_kg' => '80.250',
        ]);

        $this->get(route('trace.show', ['lotCode' => $harvestLot->lot_code]))
            ->assertOk()
            ->assertSee('Nông hộ Mùa Vàng')
            ->assertSee('Thửa Rau A')
            ->assertSee('Rau cải xanh')
            ->assertSee('01/10/2026')
            ->assertSee('Phân hữu cơ mẫu')
            ->assertSee('Thuốc sinh học mẫu')
            ->assertSee('20/10/2026')
            ->assertDontSee($farmer->name)
            ->assertDontSee($farmer->email)
            ->assertDontSee($farm->phone)
            ->assertDontSee($farm->address);
    }

    public function test_farmer_cannot_view_another_farms_harvest_lot(): void
    {
        $farm = Farm::create(['name' => 'Nông hộ khác']);
        $plot = $farm->plots()->create(['name' => 'Thửa khác', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Xoài']);
        $season = $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => '2026-01-01',
        ]);
        $harvestLot = $season->harvestLots()->create([
            'lot_code' => 'LOT-20261220-OTHR',
            'harvested_at' => '2026-12-20 08:00:00',
            'quantity_kg' => 20,
        ]);
        $ownFarm = Farm::create(['name' => 'Nông hộ của tôi']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $ownFarm->id]);

        $this->actingAs($farmer)
            ->get(route('farmer.seasons.harvest-lots.show', [$season, $harvestLot]))
            ->assertNotFound();
    }

    /**
     * @return array{0: User, 1: Season}
     */
    private function createFarmerSeason(): array
    {
        $farm = Farm::create(['name' => 'Nông hộ thử nghiệm']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $farm->id]);
        $plot = $farm->plots()->create(['name' => 'Thửa thử nghiệm', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Cà chua']);
        $season = $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => '2026-10-01',
            'status' => 'active',
        ]);

        return [$farmer, $season];
    }

    private function createBatch(string $type, string $name, ?int $phiDays): MaterialBatch
    {
        $material = Material::create([
            'name' => $name,
            'type' => $type,
            'unit' => $type === 'fertilizer' ? 'kg' : 'lít',
            'phi_days' => $phiDays,
            'is_allowed' => true,
        ]);

        return $material->batches()->create([
            'supplier' => 'Nhà cung cấp thử nghiệm',
            'batch_no' => 'LO-'.$name,
            'expiry_date' => '2027-12-31',
            'qty_in' => 100,
            'qty_remaining' => 100,
        ]);
    }

    private function createSprayingEvent(
        Season $season,
        User $farmer,
        MaterialBatch $batch,
        string $eventAt,
    ): DiaryEvent {
        return $season->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'spraying',
            'event_at' => $eventAt,
            'material_batch_id' => $batch->id,
            'quantity' => '1.000',
        ]);
    }
}

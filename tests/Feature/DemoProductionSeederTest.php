<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\Season;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoProductionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_a_complete_idempotent_demo_season_with_a_qr_label(): void
    {
        $this->travelTo('2026-12-20 12:00:00');
        $this->seed();

        $farm = Farm::query()->where('name', 'Nông hộ An Bình')->firstOrFail();
        $season = Season::query()
            ->whereHas('plot', fn ($query) => $query->where('farm_id', $farm->id)->where('name', 'Thửa 1'))
            ->whereHas('crop', fn ($query) => $query->where('name', 'Rau cải'))
            ->firstOrFail();

        $this->assertSame(1, $season->diaryEvents()->where('type', 'sowing')->count());
        $this->assertSame(2, $season->diaryEvents()->where('type', 'fertilizing')->count());
        $this->assertSame(2, $season->diaryEvents()->where('type', 'spraying')->count());
        $this->assertSame(4, StockMovement::query()
            ->where('type', 'out')
            ->whereHas('diaryEvent', fn ($query) => $query->where('season_id', $season->id))
            ->count());

        $harvestLot = $season->harvestLots()->firstOrFail();
        $this->assertSame('LOT-20261125-DEMO', $harvestLot->lot_code);
        $this->assertSame('2026-11-25', $harvestLot->harvested_at->toDateString());
        $this->assertSame('closed', $season->status);
        $this->assertSame(1, Season::query()
            ->whereHas('plot', fn ($query) => $query->where('farm_id', $farm->id)->where('name', 'Thửa 1'))
            ->whereHas('crop', fn ($query) => $query->where('name', 'Rau cải'))
            ->count());

        $this->seed();

        $demoSeasons = Season::query()
            ->whereHas('plot', fn ($query) => $query->where('farm_id', $farm->id)->where('name', 'Thửa 1'))
            ->whereHas('crop', fn ($query) => $query->where('name', 'Rau cải'))
            ->get();
        $this->assertSame(1, $demoSeasons->count());
        $this->assertSame(5, $season->diaryEvents()->count());
        $this->assertSame(1, $season->harvestLots()->count());
        $this->assertSame(4, StockMovement::query()
            ->where('type', 'out')
            ->whereHas('diaryEvent', fn ($query) => $query->where('season_id', $season->id))
            ->count());

        $farmer = User::query()->where('email', 'nongdan1@vietgap.local')->firstOrFail();
        $this->actingAs($farmer)
            ->get(route('farmer.seasons.harvest-lots.show', [$season, $harvestLot]))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee(route('trace.show', ['lotCode' => $harvestLot->lot_code]));
    }
}

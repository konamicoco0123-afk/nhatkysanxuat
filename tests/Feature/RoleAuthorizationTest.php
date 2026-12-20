<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\DiaryEvent;
use App\Models\Farm;
use App\Models\HarvestLot;
use App\Models\Plot;
use App\Models\Season;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_dashboard_only_displays_their_farm_and_plots(): void
    {
        $ownFarm = $this->createFarm('Nông hộ của tôi');
        $otherFarm = $this->createFarm('Nông hộ khác');
        $farmer = User::factory()->create([
            'role' => 'farmer',
            'farm_id' => $ownFarm->id,
        ]);
        $ownFarm->plots()->create(['name' => 'Thửa nhà tôi', 'area_m2' => 1000]);
        $otherFarm->plots()->create(['name' => 'Thửa không được xem', 'area_m2' => 2000]);

        $this->actingAs($farmer)
            ->get(route('dashboard'))
            ->assertRedirect(route('farmer.dashboard'));

        $this->get(route('farmer.dashboard'))
            ->assertOk()
            ->assertSee('Nông hộ của tôi')
            ->assertSee('Thửa nhà tôi')
            ->assertDontSee('Nông hộ khác')
            ->assertDontSee('Thửa không được xem');
    }

    public function test_farmer_cannot_open_officer_dashboard(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer']);

        $this->actingAs($farmer)
            ->get(route('officer.dashboard'))
            ->assertForbidden();
    }

    public function test_officer_can_open_the_officer_dashboard_and_manage_their_profile(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);

        $this->actingAs($officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertSee('Kho vật tư');

        $this->get(route('farmer.dashboard'))->assertForbidden();
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_inspector_can_access_and_update_their_profile(): void
    {
        $inspector = User::factory()->create(['role' => 'inspector']);

        $this->actingAs($inspector)
            ->get(route('inspector.dashboard'))
            ->assertOk()
            ->assertSee('chỉ có quyền xem')
            ->assertSee('Tài khoản');

        $this->patch(route('profile.update'), [
            'name' => 'Tên kiểm định viên mới',
            'email' => $inspector->email,
        ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-updated');

        $this->assertSame('Tên kiểm định viên mới', $inspector->fresh()->name);
        $this->assertSame('inspector', $inspector->fresh()->role);
    }

    public function test_farmer_scopes_and_policies_restrict_records_to_their_own_farm(): void
    {
        $ownFarm = $this->createFarm('Nông hộ của tôi');
        $otherFarm = $this->createFarm('Nông hộ khác');
        $farmer = User::factory()->create([
            'role' => 'farmer',
            'farm_id' => $ownFarm->id,
        ]);
        $inspector = User::factory()->create(['role' => 'inspector']);
        $officer = User::factory()->create(['role' => 'officer']);

        $ownPlot = $ownFarm->plots()->create(['name' => 'Thửa của tôi', 'area_m2' => 1000]);
        $otherPlot = $otherFarm->plots()->create(['name' => 'Thửa khác', 'area_m2' => 2000]);
        $crop = Crop::create(['name' => 'Rau cải']);
        $ownSeason = $this->createSeason($ownPlot, $crop);
        $otherSeason = $this->createSeason($otherPlot, $crop);
        $ownEvent = $this->createDiaryEvent($ownSeason, $farmer);
        $otherEvent = $this->createDiaryEvent($otherSeason, $farmer);
        $ownHarvest = $ownSeason->harvestLots()->create([
            'lot_code' => 'LOT-OWN-0001',
            'harvested_at' => '2025-02-01 09:00:00',
            'quantity_kg' => 10,
        ]);
        $otherHarvest = $otherSeason->harvestLots()->create([
            'lot_code' => 'LOT-OTHER-0001',
            'harvested_at' => '2025-02-02 09:00:00',
            'quantity_kg' => 20,
        ]);

        $this->assertSame([$ownFarm->id], Farm::visibleTo($farmer)->pluck('id')->all());
        $this->assertSame([$ownPlot->id], Plot::visibleTo($farmer)->orderBy('id')->pluck('id')->all());
        $this->assertSame([$ownSeason->id], Season::visibleTo($farmer)->orderBy('id')->pluck('id')->all());
        $this->assertSame([$ownEvent->id], DiaryEvent::visibleTo($farmer)->orderBy('id')->pluck('id')->all());
        $this->assertSame([$ownHarvest->id], HarvestLot::visibleTo($farmer)->orderBy('id')->pluck('id')->all());

        $this->assertTrue($farmer->can('view', $ownPlot));
        $this->assertFalse($farmer->can('view', $otherPlot));
        $this->assertTrue($officer->can('view', $otherPlot));
        $this->assertTrue($inspector->can('view', $otherPlot));
        $this->assertFalse($inspector->can('update', $otherPlot));
        $this->assertFalse($farmer->can('view', $otherEvent));
        $this->assertFalse($farmer->can('view', $otherHarvest));
    }

    public function test_role_dashboards_require_authentication(): void
    {
        $this->get(route('farmer.dashboard'))
            ->assertRedirect(route('login'));
    }

    private function createFarm(string $name): Farm
    {
        return Farm::create(['name' => $name]);
    }

    private function createSeason(Plot $plot, Crop $crop): Season
    {
        return $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => '2025-01-01',
            'status' => 'active',
        ]);
    }

    private function createDiaryEvent(Season $season, User $user): DiaryEvent
    {
        return $season->diaryEvents()->create([
            'user_id' => $user->id,
            'type' => 'sowing',
            'event_at' => '2025-01-02 08:00:00',
            'note' => 'Gieo trồng mẫu',
        ]);
    }
}

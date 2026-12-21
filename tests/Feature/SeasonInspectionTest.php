<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\Farm;
use App\Models\Plot;
use App\Models\Season;
use App\Models\SeasonInspection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeasonInspectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_inspector_can_create_each_result_and_the_inspections_are_audited(): void
    {
        $farm = Farm::create(['name' => 'Nông hộ ghi nhận']);
        $plot = $farm->plots()->create(['name' => 'Thửa ghi nhận', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Rau cải']);
        $season = $this->createSeason($plot, $crop);
        $inspector = User::factory()->create(['role' => 'inspector']);
        $results = [
            'passed' => null,
            'needs_fix' => 'Cần bổ sung biện pháp khắc phục.',
            'failed' => 'Không đáp ứng yêu cầu kiểm tra.',
        ];

        $this->travelTo('2026-12-21 12:00:00');
        $this->actingAs($inspector);

        foreach ($results as $result => $notes) {
            $this->post(route('inspector.seasons.inspections.store', $season), [
                'result' => $result,
                'inspected_at' => '2026-12-21T11:00',
                'notes' => $notes,
            ])
                ->assertRedirect(route('review.seasons.show', $season))
                ->assertSessionHas('success', 'Đã lưu biên bản kiểm định mùa vụ.');

            $inspection = SeasonInspection::query()
                ->where('season_id', $season->id)
                ->where('result', $result)
                ->firstOrFail();

            $this->assertModelExists($inspection);
            $this->assertSame($inspector->id, $inspection->inspector_id);
            $this->assertDatabaseHas('audit_logs', [
                'table_name' => 'season_inspections',
                'record_id' => $inspection->id,
                'action' => 'created',
            ]);
        }

        $this->get(route('review.seasons.show', $season))
            ->assertOk()
            ->assertSee('Lập biên bản kiểm định')
            ->assertSee('Đạt')
            ->assertSee('Cần khắc phục')
            ->assertSee('Không đạt');

        $this->get(route('inspector.dashboard'))
            ->assertOk()
            ->assertSee('Biên bản kiểm định đã lập');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function resultsRequiringNotes(): array
    {
        return [
            'needs_fix requires notes' => ['needs_fix'],
            'failed requires notes' => ['failed'],
        ];
    }

    #[DataProvider('resultsRequiringNotes')]
    public function test_notes_are_required_for_non_passed_inspections(string $result): void
    {
        $farm = Farm::create(['name' => 'Nông hộ thiếu ghi chú']);
        $plot = $farm->plots()->create(['name' => 'Thửa thiếu ghi chú', 'area_m2' => 900]);
        $crop = Crop::create(['name' => 'Dưa leo']);
        $season = $this->createSeason($plot, $crop);
        $inspector = User::factory()->create(['role' => 'inspector']);
        $this->travelTo('2026-12-21 12:00:00');

        $this->actingAs($inspector)
            ->post(route('inspector.seasons.inspections.store', $season), [
                'result' => $result,
                'inspected_at' => '2026-12-21T11:00',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['notes']);

        $this->assertDatabaseCount('season_inspections', 0);
    }

    public function test_rejects_an_invalid_result_and_a_future_inspection_time(): void
    {
        $farm = Farm::create(['name' => 'Nông hộ thời gian']);
        $plot = $farm->plots()->create(['name' => 'Thửa thời gian', 'area_m2' => 700]);
        $crop = Crop::create(['name' => 'Cà chua']);
        $season = $this->createSeason($plot, $crop);
        $inspector = User::factory()->create(['role' => 'inspector']);
        $this->travelTo('2026-12-21 12:00:00');

        $this->actingAs($inspector)
            ->post(route('inspector.seasons.inspections.store', $season), [
                'result' => 'unknown',
                'inspected_at' => '2026-12-21T13:00',
                'notes' => 'Ghi chú kiểm tra.',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['result', 'inspected_at']);

        $this->assertDatabaseCount('season_inspections', 0);
    }

    public function test_farmer_and_officer_are_forbidden_from_creating_inspections(): void
    {
        $farm = Farm::create(['name' => 'Nông hộ phân quyền']);
        $plot = $farm->plots()->create(['name' => 'Thửa phân quyền', 'area_m2' => 600]);
        $crop = Crop::create(['name' => 'Ớt']);
        $season = $this->createSeason($plot, $crop);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $farm->id]);
        $officer = User::factory()->create(['role' => 'officer']);

        foreach ([$farmer, $officer] as $user) {
            $this->actingAs($user)
                ->post(route('inspector.seasons.inspections.store', $season), [
                    'result' => 'passed',
                    'inspected_at' => now()->subMinute()->format('Y-m-d\TH:i'),
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('season_inspections', 0);
    }

    public function test_farmer_sees_only_own_season_inspections_and_deleted_inspector_safely(): void
    {
        $ownFarm = Farm::create(['name' => 'Nông hộ của tôi']);
        $otherFarm = Farm::create(['name' => 'Nông hộ khác']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $ownFarm->id]);
        $inspector = User::factory()->create(['role' => 'inspector', 'name' => 'Kiểm định viên đã xóa']);
        $crop = Crop::create(['name' => 'Bắp cải']);
        $ownPlot = $ownFarm->plots()->create(['name' => 'Thửa của tôi', 'area_m2' => 1000]);
        $otherPlot = $otherFarm->plots()->create(['name' => 'Thửa hộ khác', 'area_m2' => 2000]);
        $ownSeason = $this->createSeason($ownPlot, $crop);
        $otherSeason = $this->createSeason($otherPlot, $crop);
        SeasonInspection::create([
            'season_id' => $ownSeason->id,
            'inspector_id' => $inspector->id,
            'result' => 'needs_fix',
            'inspected_at' => '2026-12-20 10:00:00',
            'notes' => 'Ý kiến dành riêng cho nông hộ này.',
        ]);
        SeasonInspection::create([
            'season_id' => $otherSeason->id,
            'inspector_id' => $inspector->id,
            'result' => 'failed',
            'inspected_at' => '2026-12-20 11:00:00',
            'notes' => 'Ghi chú riêng của hộ khác.',
        ]);
        $inspector->delete();

        $this->actingAs($farmer)
            ->get(route('farmer.seasons.show', $ownSeason))
            ->assertOk()
            ->assertSee('Kết quả kiểm định')
            ->assertSee('Cần khắc phục')
            ->assertSee('Ý kiến dành riêng cho nông hộ này.')
            ->assertSee('Tài khoản đã xóa')
            ->assertDontSee('Ghi chú riêng của hộ khác.')
            ->assertDontSee('Không đạt');

        $this->get(route('farmer.seasons.report', $ownSeason))
            ->assertOk()
            ->assertSee('Tóm tắt biên bản kiểm định')
            ->assertSee('Ý kiến dành riêng cho nông hộ này.')
            ->assertSee('Tài khoản đã xóa');

        $this->assertDatabaseHas('season_inspections', [
            'season_id' => $ownSeason->id,
            'inspector_id' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'table_name' => 'season_inspections',
            'action' => 'created',
        ]);
    }

    public function test_officer_can_view_inspection_records_without_the_inspector_form(): void
    {
        $farm = Farm::create(['name' => 'Nông hộ cán bộ']);
        $plot = $farm->plots()->create(['name' => 'Thửa cán bộ', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Khoai lang']);
        $season = $this->createSeason($plot, $crop);
        $inspector = User::factory()->create(['role' => 'inspector']);
        SeasonInspection::create([
            'season_id' => $season->id,
            'inspector_id' => $inspector->id,
            'result' => 'passed',
            'inspected_at' => now()->subHour(),
        ]);
        $officer = User::factory()->create(['role' => 'officer']);

        $this->actingAs($officer)
            ->get(route('review.seasons.show', $season))
            ->assertOk()
            ->assertSee('Biên bản kiểm định')
            ->assertSee('Đạt')
            ->assertDontSee('Lập biên bản kiểm định');
    }

    private function createSeason(Plot $plot, Crop $crop): Season
    {
        return $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => today()->toDateString(),
            'status' => 'active',
        ]);
    }
}

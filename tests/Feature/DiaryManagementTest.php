<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\DiaryEvent;
use App\Models\Farm;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Season;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiaryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_can_create_a_season_for_a_plot_in_their_farm(): void
    {
        $farm = Farm::create(['name' => 'Nông hộ An Bình']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $farm->id]);
        $plot = $farm->plots()->create(['name' => 'Thửa số 1', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Rau cải']);

        $response = $this->actingAs($farmer)
            ->post(route('farmer.seasons.store'), [
                'plot_id' => $plot->id,
                'crop_id' => $crop->id,
                'started_at' => today()->toDateString(),
            ]);

        $season = Season::query()->firstOrFail();
        $response->assertRedirect(route('farmer.seasons.show', $season))
            ->assertSessionHas('success', 'Đã tạo mùa vụ.');
        $this->assertDatabaseHas('seasons', ['id' => $season->id, 'status' => 'active']);
    }

    public function test_farmer_cannot_create_or_view_a_season_for_another_farm(): void
    {
        $ownFarm = Farm::create(['name' => 'Nông hộ của tôi']);
        $otherFarm = Farm::create(['name' => 'Nông hộ khác']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $ownFarm->id]);
        $ownPlot = $ownFarm->plots()->create(['name' => 'Thửa nhà tôi', 'area_m2' => 1000]);
        $otherPlot = $otherFarm->plots()->create(['name' => 'Thửa riêng', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Lúa']);
        $ownSeason = $ownPlot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => today()->toDateString(),
        ]);
        $otherSeason = $otherPlot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => today()->toDateString(),
        ]);
        $otherEvent = $otherSeason->diaryEvents()->create([
            'user_id' => $farmer->id,
            'type' => 'sowing',
            'event_at' => now()->subHour(),
        ]);

        $this->actingAs($farmer)
            ->from(route('farmer.seasons.create'))
            ->post(route('farmer.seasons.store'), [
                'plot_id' => $otherPlot->id,
                'crop_id' => $crop->id,
                'started_at' => today()->toDateString(),
            ])
            ->assertRedirect(route('farmer.seasons.create'))
            ->assertSessionHasErrors([
                'plot_id' => 'Thửa đất được chọn không thuộc nông hộ của bạn.',
            ]);

        $this->post(route('farmer.seasons.events.store', $otherSeason))->assertNotFound();
        $this->put(route('farmer.seasons.events.update', [$ownSeason, $otherEvent]))->assertNotFound();
        $this->delete(route('farmer.seasons.events.destroy', [$ownSeason, $otherEvent]))->assertNotFound();

        $this->get(route('farmer.seasons.show', $otherSeason))->assertNotFound();
        $this->assertDatabaseCount('seasons', 2);
    }

    public function test_farmer_can_record_a_sowing_event_and_creation_audit(): void
    {
        [$farmer, $season] = $this->createFarmerSeason();

        $this->actingAs($farmer)
            ->post(route('farmer.seasons.events.store', $season), [
                'type' => 'sowing',
                'event_at' => now()->subHour()->format('Y-m-d H:i:s'),
                'note' => 'Gieo hạt rau cải.',
            ])
            ->assertRedirect(route('farmer.seasons.show', $season))
            ->assertSessionHas('success', 'Đã ghi nhận hoạt động sản xuất.');

        $event = DiaryEvent::query()->firstOrFail();
        $this->assertSame('sowing', $event->type);
        $this->assertNull($event->material_batch_id);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $farmer->id,
            'table_name' => 'diary_events',
            'record_id' => $event->id,
            'action' => 'created',
        ]);

        $this->get(route('farmer.seasons.show', $season))
            ->assertOk()
            ->assertSee('Dòng thời gian sản xuất')
            ->assertSee('Gieo hạt rau cải.');
        $this->get(route('farmer.seasons.events.create', $season))
            ->assertOk()
            ->assertSee('Loại hoạt động')
            ->assertSee('Xuống giống')
            ->assertSee('Lô vật tư');
    }

    public function test_fertilizing_event_deducts_stock_and_records_outgoing_movement(): void
    {
        [$farmer, $season] = $this->createFarmerSeason();
        $batch = $this->createBatch('fertilizer', 'Phân hữu cơ', true, 'PHAN-001', 20);

        $this->actingAs($farmer)
            ->post(route('farmer.seasons.events.store', $season), $this->eventPayload('fertilizing', $batch, '3.125'))
            ->assertRedirect(route('farmer.seasons.show', $season));

        $event = DiaryEvent::query()->firstOrFail();
        $this->assertSame('fertilizing', $event->type);
        $this->assertSame($batch->id, $event->material_batch_id);
        $this->assertSame('3.125', $event->quantity);
        $this->assertSame('16.875', $batch->fresh()->qty_remaining);
        $this->assertDatabaseHas('stock_movements', [
            'material_batch_id' => $batch->id,
            'diary_event_id' => $event->id,
            'type' => 'out',
            'qty' => '3.125',
        ]);
    }

    public function test_farmer_cannot_use_more_material_than_the_batch_balance(): void
    {
        [$farmer, $season] = $this->createFarmerSeason();
        $batch = $this->createBatch('fertilizer', 'Phân hữu cơ', true, 'PHAN-002', 5);

        $this->actingAs($farmer)
            ->from(route('farmer.seasons.events.create', $season))
            ->post(route('farmer.seasons.events.store', $season), $this->eventPayload('fertilizing', $batch, '5.001'))
            ->assertRedirect(route('farmer.seasons.events.create', $season))
            ->assertSessionHasErrors([
                'quantity' => 'Số lượng sử dụng vượt quá tồn kho của lô vật tư.',
            ]);

        $this->assertSame('5.000', $batch->fresh()->qty_remaining);
        $this->assertDatabaseCount('diary_events', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_farmer_cannot_use_a_material_that_is_not_allowed(): void
    {
        [$farmer, $season] = $this->createFarmerSeason();
        $batch = $this->createBatch('pesticide', 'Thuốc chưa duyệt', false, 'THUOC-CAM', 10);

        $this->actingAs($farmer)
            ->from(route('farmer.seasons.events.create', $season))
            ->post(route('farmer.seasons.events.store', $season), $this->eventPayload('spraying', $batch, '1'))
            ->assertRedirect(route('farmer.seasons.events.create', $season))
            ->assertSessionHasErrors([
                'material_batch_id' => 'Vật tư này không được phép sử dụng.',
            ]);

        $this->assertSame('10.000', $batch->fresh()->qty_remaining);
        $this->assertDatabaseCount('diary_events', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_farmer_cannot_use_an_expired_batch(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 20)->startOfDay());
        [$farmer, $season] = $this->createFarmerSeason();
        $batch = $this->createBatch('fertilizer', 'Phân hết hạn', true, 'PHAN-HET-HAN', 10, '2026-12-19');

        $this->actingAs($farmer)
            ->from(route('farmer.seasons.events.create', $season))
            ->post(route('farmer.seasons.events.store', $season), $this->eventPayload('fertilizing', $batch, '1'))
            ->assertRedirect(route('farmer.seasons.events.create', $season))
            ->assertSessionHasErrors([
                'material_batch_id' => 'Lô vật tư đã hết hạn sử dụng.',
            ]);

        $this->assertSame('10.000', $batch->fresh()->qty_remaining);
        $this->assertDatabaseCount('diary_events', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_farmer_cannot_use_a_material_type_that_does_not_match_the_event(): void
    {
        [$farmer, $season] = $this->createFarmerSeason();
        $batch = $this->createBatch('pesticide', 'Thuốc mẫu', true, 'THUOC-001', 10);

        $this->actingAs($farmer)
            ->from(route('farmer.seasons.events.create', $season))
            ->post(route('farmer.seasons.events.store', $season), $this->eventPayload('fertilizing', $batch, '1'))
            ->assertRedirect(route('farmer.seasons.events.create', $season))
            ->assertSessionHasErrors('material_batch_id');

        $this->assertSame('10.000', $batch->fresh()->qty_remaining);
        $this->assertDatabaseCount('diary_events', 0);
    }

    public function test_editing_material_usage_reverses_old_balance_and_audits_changes(): void
    {
        [$farmer, $season] = $this->createFarmerSeason();
        $oldBatch = $this->createBatch('fertilizer', 'Phân cũ', true, 'PHAN-CU', 10);
        $newBatch = $this->createBatch('fertilizer', 'Phân mới', true, 'PHAN-MOI', 20);

        $this->actingAs($farmer)
            ->post(route('farmer.seasons.events.store', $season), $this->eventPayload('fertilizing', $oldBatch, '3'))
            ->assertRedirect(route('farmer.seasons.show', $season));

        $event = DiaryEvent::query()->firstOrFail();
        $this->get(route('farmer.seasons.events.edit', [$season, $event]))
            ->assertOk()
            ->assertSee('Sửa hoạt động sản xuất')
            ->assertSee('Lưu thay đổi');

        $this->put(
            route('farmer.seasons.events.update', [$season, $event]),
            $this->eventPayload('fertilizing', $newBatch, '4', 'Cập nhật lượng phân'),
        )->assertRedirect(route('farmer.seasons.show', $season));

        $this->assertSame('10.000', $oldBatch->fresh()->qty_remaining);
        $this->assertSame('16.000', $newBatch->fresh()->qty_remaining);
        $this->assertSame($newBatch->id, $event->fresh()->material_batch_id);
        $this->assertDatabaseCount('stock_movements', 3);
        $this->assertDatabaseHas('stock_movements', [
            'material_batch_id' => $oldBatch->id,
            'diary_event_id' => $event->id,
            'type' => 'in',
            'qty' => '3.000',
        ]);

        $updatedAudit = AuditLog::query()->where('action', 'updated')->firstOrFail();
        $this->assertSame('fertilizing', $updatedAudit->old_values['type']);
        $this->assertSame($newBatch->id, (int) $updatedAudit->new_values['material_batch_id']);
    }

    public function test_deleting_a_material_event_soft_deletes_it_and_returns_stock(): void
    {
        [$farmer, $season] = $this->createFarmerSeason();
        $batch = $this->createBatch('pesticide', 'Thuốc trừ sâu', true, 'THUOC-002', 10);

        $this->actingAs($farmer)
            ->post(route('farmer.seasons.events.store', $season), $this->eventPayload('spraying', $batch, '2'))
            ->assertRedirect(route('farmer.seasons.show', $season));

        $event = DiaryEvent::query()->firstOrFail();
        $this->delete(route('farmer.seasons.events.destroy', [$season, $event]))
            ->assertRedirect(route('farmer.seasons.show', $season))
            ->assertSessionHas('success', 'Đã xóa mềm sự kiện và hoàn lại vật tư vào kho.');

        $this->assertSoftDeleted('diary_events', ['id' => $event->id]);
        $this->assertSame('10.000', $batch->fresh()->qty_remaining);
        $this->assertDatabaseHas('stock_movements', [
            'material_batch_id' => $batch->id,
            'diary_event_id' => $event->id,
            'type' => 'in',
            'qty' => '2.000',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'record_id' => $event->id,
            'action' => 'deleted',
        ]);

        $officer = User::factory()->create(['role' => 'officer']);
        $this->actingAs($officer)
            ->get(route('officer.inventory.movements'))
            ->assertOk()
            ->assertSee('Hoàn kho')
            ->assertSee('Nhật ký #'.$event->id);
    }

    public function test_only_the_owning_farmer_can_access_diary_routes(): void
    {
        $otherFarm = Farm::create(['name' => 'Nông hộ khác']);
        $plot = $otherFarm->plots()->create(['name' => 'Thửa khác', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Cà chua']);
        $season = $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => today()->toDateString(),
        ]);
        $farmer = User::factory()->create(['role' => 'farmer']);
        $inspector = User::factory()->create(['role' => 'inspector']);

        $this->actingAs($farmer)
            ->get(route('farmer.seasons.show', $season))
            ->assertNotFound();

        $this->actingAs($inspector)
            ->get(route('farmer.seasons.index'))
            ->assertForbidden();

        $this->assertDatabaseCount('diary_events', 0);
    }

    public function test_season_pages_require_authentication(): void
    {
        $this->get(route('farmer.seasons.index'))
            ->assertRedirect(route('login'));
    }

    /**
     * @return array{0: User, 1: Season}
     */
    private function createFarmerSeason(): array
    {
        $farm = Farm::create(['name' => 'Nông hộ thử nghiệm']);
        $farmer = User::factory()->create(['role' => 'farmer', 'farm_id' => $farm->id]);
        $plot = $farm->plots()->create(['name' => 'Thửa thử nghiệm', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Rau thử nghiệm']);
        $season = $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => today()->toDateString(),
        ]);

        return [$farmer, $season];
    }

    private function createBatch(
        string $type,
        string $name,
        bool $isAllowed,
        string $batchNo,
        int $quantity,
        ?string $expiryDate = null,
    ): MaterialBatch {
        $material = Material::create([
            'name' => $name,
            'type' => $type,
            'unit' => $type === 'fertilizer' ? 'kg' : 'lít',
            'phi_days' => $type === 'pesticide' ? 7 : null,
            'is_allowed' => $isAllowed,
        ]);

        return $material->batches()->create([
            'supplier' => 'Nhà cung cấp thử nghiệm',
            'batch_no' => $batchNo,
            'expiry_date' => $expiryDate ?? today()->addYear()->toDateString(),
            'qty_in' => $quantity,
            'qty_remaining' => $quantity,
        ]);
    }

    /**
     * @return array{type: string, event_at: string, material_batch_id?: int, quantity?: string, note?: string}
     */
    private function eventPayload(string $type, ?MaterialBatch $batch, ?string $quantity, string $note = 'Ghi nhận hoạt động'): array
    {
        $payload = [
            'type' => $type,
            'event_at' => now()->subHour()->format('Y-m-d H:i:s'),
            'note' => $note,
        ];

        if ($batch !== null) {
            $payload['material_batch_id'] = $batch->id;
            $payload['quantity'] = $quantity;
        }

        return $payload;
    }
}

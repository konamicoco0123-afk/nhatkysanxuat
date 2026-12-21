<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\Farm;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_can_create_update_and_delete_a_farm(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);

        $this->actingAs($officer)
            ->post(route('officer.farms.store'), [
                'name' => 'Nông hộ Mới',
                'address' => 'Xã Tân Phú',
                'phone' => '0901234567',
            ])
            ->assertRedirect(route('officer.farms.index'))
            ->assertSessionHas('success', 'Đã thêm nông hộ.');

        $farm = Farm::query()->where('name', 'Nông hộ Mới')->firstOrFail();
        $this->assertSame('Xã Tân Phú', $farm->address);

        $this->put(route('officer.farms.update', $farm), [
            'name' => 'Nông hộ Đã sửa',
            'address' => 'Xã Phú Hòa',
            'phone' => '0907654321',
        ])->assertRedirect(route('officer.farms.index'));

        $this->assertSame('Nông hộ Đã sửa', $farm->fresh()->name);

        $this->delete(route('officer.farms.destroy', $farm))
            ->assertRedirect(route('officer.farms.index'))
            ->assertSessionHas('success', 'Đã xóa nông hộ.');

        $this->assertDatabaseMissing('farms', ['id' => $farm->id]);
    }

    public function test_officer_can_create_and_delete_a_plot_and_crop(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $farm = Farm::create(['name' => 'Nông hộ Mẫu']);

        $this->actingAs($officer)
            ->post(route('officer.plots.store'), [
                'farm_id' => $farm->id,
                'name' => 'Thửa rau',
                'area_m2' => 1250,
                'location' => 'Khu A',
            ])
            ->assertRedirect(route('officer.plots.index'));

        $plot = Plot::query()->where('name', 'Thửa rau')->firstOrFail();
        $this->assertSame($farm->id, $plot->farm_id);

        $this->post(route('officer.crops.store'), ['name' => 'Cà chua'])
            ->assertRedirect(route('officer.crops.index'));

        $crop = Crop::query()->where('name', 'Cà chua')->firstOrFail();
        $this->put(route('officer.crops.update', $crop), ['name' => 'Cà chua bi'])
            ->assertRedirect(route('officer.crops.index'));

        $this->assertSame('Cà chua bi', $crop->fresh()->name);

        $this->delete(route('officer.crops.destroy', $crop))
            ->assertRedirect(route('officer.crops.index'));

        $this->delete(route('officer.plots.destroy', $plot))
            ->assertRedirect(route('officer.plots.index'));

        $this->assertDatabaseMissing('crops', ['id' => $crop->id]);
        $this->assertDatabaseMissing('plots', ['id' => $plot->id]);
    }

    public function test_officer_can_manage_materials_and_pesticides_require_withholding_period(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $this->actingAs($officer);

        $this->get(route('officer.materials.create'))
            ->assertOk()
            ->assertSee('Thời gian cách ly (ngày)')
            ->assertSee('Thuốc bảo vệ thực vật');

        $this->from(route('officer.materials.create'))
            ->post(route('officer.materials.store'), [
                'name' => 'Thuốc mẫu',
                'type' => 'pesticide',
                'active_ingredient' => 'Hoạt chất A',
                'unit' => 'lít',
                'is_allowed' => '1',
            ])
            ->assertRedirect(route('officer.materials.create'))
            ->assertSessionHasErrors([
                'phi_days' => 'Vui lòng nhập thời gian cách ly cho thuốc bảo vệ thực vật.',
            ]);

        $this->from(route('officer.materials.create'))
            ->post(route('officer.materials.store'), [
                'name' => 'Phân có thời gian cách ly không hợp lệ',
                'type' => 'fertilizer',
                'active_ingredient' => '',
                'unit' => 'kg',
                'phi_days' => 7,
                'is_allowed' => '1',
            ])
            ->assertRedirect(route('officer.materials.create'))
            ->assertSessionHasErrors([
                'phi_days' => 'Phân bón không áp dụng thời gian cách ly.',
            ]);

        $this->assertDatabaseMissing('materials', ['name' => 'Phân có thời gian cách ly không hợp lệ']);

        $this->post(route('officer.materials.store'), [
            'name' => 'Phân hữu cơ',
            'type' => 'fertilizer',
            'active_ingredient' => '',
            'unit' => 'kg',
            'phi_days' => '',
            'is_allowed' => '1',
        ])->assertRedirect(route('officer.materials.index'));

        $fertilizer = Material::query()->where('name', 'Phân hữu cơ')->firstOrFail();
        $this->assertNull($fertilizer->phi_days);

        $this->post(route('officer.materials.store'), [
            'name' => 'Thuốc mẫu',
            'type' => 'pesticide',
            'active_ingredient' => 'Hoạt chất A',
            'unit' => 'lít',
            'phi_days' => 7,
            'is_allowed' => '1',
        ])->assertRedirect(route('officer.materials.index'));

        $pesticide = Material::query()->where('name', 'Thuốc mẫu')->firstOrFail();
        $this->assertSame(7, $pesticide->phi_days);

        $this->put(route('officer.materials.update', $pesticide), [
            'name' => 'Thuốc mẫu cập nhật',
            'type' => 'pesticide',
            'active_ingredient' => 'Hoạt chất A',
            'unit' => 'lít',
            'phi_days' => 14,
            'is_allowed' => '0',
        ])->assertRedirect(route('officer.materials.index'));

        $this->assertSame(14, $pesticide->fresh()->phi_days);
        $this->assertFalse($pesticide->fresh()->is_allowed);

        $this->delete(route('officer.materials.destroy', $pesticide))
            ->assertRedirect(route('officer.materials.index'));
        $this->assertDatabaseMissing('materials', ['id' => $pesticide->id]);
    }

    public function test_officer_cannot_reassign_a_plot_with_seasons_to_another_farm(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $farm = Farm::create(['name' => 'Nông hộ cũ']);
        $otherFarm = Farm::create(['name' => 'Nông hộ mới']);
        $plot = $farm->plots()->create(['name' => 'Thửa có mùa vụ', 'area_m2' => 1000]);
        $crop = Crop::create(['name' => 'Cà chua']);
        $plot->seasons()->create([
            'crop_id' => $crop->id,
            'started_at' => today()->toDateString(),
        ]);

        $this->actingAs($officer)
            ->from(route('officer.plots.edit', $plot))
            ->put(route('officer.plots.update', $plot), [
                'farm_id' => $otherFarm->id,
                'name' => 'Tên không được đổi',
                'area_m2' => 1000,
                'location' => '',
            ])
            ->assertRedirect(route('officer.plots.edit', $plot))
            ->assertSessionHasErrors([
                'farm_id' => 'Không thể chuyển thửa đất sang nông hộ khác khi đã có mùa vụ.',
            ]);

        $this->assertSame($farm->id, $plot->fresh()->farm_id);
        $this->assertSame('Thửa có mùa vụ', $plot->fresh()->name);
    }

    public function test_officer_cannot_change_material_type_after_batches_exist(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $material = Material::create([
            'name' => 'Thuốc đang có lô',
            'type' => 'pesticide',
            'unit' => 'lít',
            'phi_days' => 7,
            'is_allowed' => true,
        ]);
        $material->batches()->create([
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'THUOC-DA-CO-LO',
            'expiry_date' => today()->addYear()->toDateString(),
            'qty_in' => 10,
            'qty_remaining' => 10,
        ]);

        $this->actingAs($officer)
            ->from(route('officer.materials.edit', $material))
            ->put(route('officer.materials.update', $material), [
                'name' => 'Tên không được đổi',
                'type' => 'fertilizer',
                'active_ingredient' => '',
                'unit' => 'kg',
                'phi_days' => '',
                'is_allowed' => '1',
            ])
            ->assertRedirect(route('officer.materials.edit', $material))
            ->assertSessionHasErrors([
                'type' => 'Không thể thay đổi loại vật tư khi đã có lô trong kho.',
            ]);

        $this->assertSame('pesticide', $material->fresh()->type);
        $this->assertSame('Thuốc đang có lô', $material->fresh()->name);
    }

    public function test_farmer_only_sees_and_creates_plots_for_their_own_farm(): void
    {
        $ownFarm = Farm::create(['name' => 'Nông hộ của tôi']);
        $otherFarm = Farm::create(['name' => 'Nông hộ khác']);
        $farmer = User::factory()->create([
            'role' => 'farmer',
            'farm_id' => $ownFarm->id,
        ]);
        $ownFarm->plots()->create(['name' => 'Thửa nhà tôi', 'area_m2' => 1000]);
        $otherFarm->plots()->create(['name' => 'Thửa không được xem', 'area_m2' => 2000]);

        $this->actingAs($farmer)
            ->get(route('farmer.plots.index'))
            ->assertOk()
            ->assertSee('Thửa nhà tôi')
            ->assertDontSee('Thửa không được xem');

        $this->from(route('farmer.plots.create'))
            ->post(route('farmer.plots.store'), [
                'farm_id' => $otherFarm->id,
                'name' => 'Thửa gửi sai hộ',
                'area_m2' => 500,
            ])
            ->assertRedirect(route('farmer.plots.create'))
            ->assertSessionHasErrors('farm_id');

        $this->assertDatabaseMissing('plots', ['name' => 'Thửa gửi sai hộ']);

        $this->post(route('farmer.plots.store'), [
            'name' => 'Thửa mới của tôi',
            'area_m2' => 750,
            'location' => 'Khu B',
        ])->assertRedirect(route('farmer.plots.index'));

        $newPlot = Plot::query()->where('name', 'Thửa mới của tôi')->firstOrFail();
        $this->assertSame($ownFarm->id, $newPlot->farm_id);
    }

    public function test_inspector_and_farmer_cannot_open_officer_catalog_routes(): void
    {
        $inspector = User::factory()->create(['role' => 'inspector']);
        $farmer = User::factory()->create(['role' => 'farmer']);

        $this->actingAs($inspector)
            ->get(route('officer.materials.index'))
            ->assertForbidden();

        $this->actingAs($farmer)
            ->post(route('officer.crops.store'), ['name' => 'Không được phép'])
            ->assertForbidden();

        $this->assertDatabaseMissing('crops', ['name' => 'Không được phép']);
    }

    public function test_catalog_pages_are_paginated_and_do_not_delete_materials_in_use(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);

        $farms = collect(range(1, 11))->map(
            fn (int $number): Farm => Farm::create(['name' => sprintf('Nông hộ %02d', $number)]),
        );

        $this->actingAs($officer)
            ->get(route('officer.farms.index'))
            ->assertOk()
            ->assertSee('Nông hộ 01')
            ->assertDontSee('Nông hộ 11')
            ->assertSee('pagination');

        $material = Material::create([
            'name' => 'Phân đang có tồn',
            'type' => 'fertilizer',
            'unit' => 'kg',
            'is_allowed' => true,
        ]);
        MaterialBatch::create([
            'material_id' => $material->id,
            'supplier' => 'Nhà cung cấp',
            'batch_no' => 'TEST-001',
            'expiry_date' => '2027-12-31',
            'qty_in' => 10,
            'qty_remaining' => 10,
        ]);

        $this->delete(route('officer.materials.destroy', $material))
            ->assertRedirect(route('officer.materials.index'))
            ->assertSessionHas('error', 'Không thể xóa vật tư đang có lô trong kho.');

        $this->assertModelExists($material);
    }
}

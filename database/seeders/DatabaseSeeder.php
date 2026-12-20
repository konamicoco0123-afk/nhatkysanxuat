<?php

namespace Database\Seeders;

use App\Models\Crop;
use App\Models\Farm;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $farms = [
            Farm::updateOrCreate(
                ['name' => 'Nông hộ An Bình'],
                ['address' => 'Xã Tân Phú, huyện Châu Thành', 'phone' => '0900000001'],
            ),
            Farm::updateOrCreate(
                ['name' => 'Nông hộ Đồng Xanh'],
                ['address' => 'Xã Phú Hòa, huyện Châu Thành', 'phone' => '0900000002'],
            ),
        ];

        User::updateOrCreate(
            ['email' => 'canbo@vietgap.local'],
            ['name' => 'Cán bộ HTX', 'email_verified_at' => now(), 'password' => Hash::make('password'), 'role' => 'officer', 'farm_id' => null],
        );
        User::updateOrCreate(
            ['email' => 'kiemduyet@vietgap.local'],
            ['name' => 'Kiểm định viên', 'email_verified_at' => now(), 'password' => Hash::make('password'), 'role' => 'inspector', 'farm_id' => null],
        );
        User::updateOrCreate(
            ['email' => 'nongdan1@vietgap.local'],
            ['name' => 'Nông dân An Bình', 'email_verified_at' => now(), 'password' => Hash::make('password'), 'role' => 'farmer', 'farm_id' => $farms[0]->id],
        );
        User::updateOrCreate(
            ['email' => 'nongdan2@vietgap.local'],
            ['name' => 'Nông dân Đồng Xanh', 'email_verified_at' => now(), 'password' => Hash::make('password'), 'role' => 'farmer', 'farm_id' => $farms[1]->id],
        );

        foreach ($farms as $farmIndex => $farm) {
            foreach ([1, 2] as $plotNumber) {
                Plot::updateOrCreate(
                    ['farm_id' => $farm->id, 'name' => 'Thửa '.$plotNumber],
                    [
                        'area_m2' => 1200 + ($farmIndex * 300) + ($plotNumber * 100),
                        'location' => 'Khu sản xuất '.($farmIndex + 1),
                    ],
                );
            }
        }

        foreach (['Rau cải', 'Lúa', 'Xoài'] as $cropName) {
            Crop::updateOrCreate(['name' => $cropName]);
        }

        $materials = [
            ['name' => 'Phân hữu cơ vi sinh mẫu', 'type' => 'fertilizer', 'active_ingredient' => null, 'unit' => 'kg', 'phi_days' => null, 'is_allowed' => true],
            ['name' => 'Phân NPK mẫu', 'type' => 'fertilizer', 'active_ingredient' => null, 'unit' => 'kg', 'phi_days' => null, 'is_allowed' => true],
            ['name' => 'Phân đạm mẫu', 'type' => 'fertilizer', 'active_ingredient' => null, 'unit' => 'kg', 'phi_days' => null, 'is_allowed' => true],
            ['name' => 'Phân kali mẫu', 'type' => 'fertilizer', 'active_ingredient' => null, 'unit' => 'kg', 'phi_days' => null, 'is_allowed' => true],
            ['name' => 'Chế phẩm sinh học mẫu A', 'type' => 'pesticide', 'active_ingredient' => 'Chế phẩm sinh học minh họa', 'unit' => 'lít', 'phi_days' => 7, 'is_allowed' => true],
            ['name' => 'Thuốc BVTV mẫu B', 'type' => 'pesticide', 'active_ingredient' => 'Hoạt chất minh họa B', 'unit' => 'lít', 'phi_days' => 14, 'is_allowed' => true],
            ['name' => 'Thuốc BVTV mẫu C', 'type' => 'pesticide', 'active_ingredient' => 'Hoạt chất minh họa C', 'unit' => 'kg', 'phi_days' => 7, 'is_allowed' => true],
            ['name' => 'Thuốc BVTV chưa được duyệt mẫu', 'type' => 'pesticide', 'active_ingredient' => 'Hoạt chất minh họa D', 'unit' => 'lít', 'phi_days' => 14, 'is_allowed' => false],
        ];

        foreach ($materials as $materialIndex => $attributes) {
            $material = Material::updateOrCreate(
                ['name' => $attributes['name']],
                $attributes,
            );

            foreach ([1, 2] as $batchNumber) {
                $batchNo = sprintf('DEMO-%02d-%02d', $materialIndex + 1, $batchNumber);
                $quantity = 100 + ($batchNumber * 50);

                $batch = MaterialBatch::firstOrCreate(
                    ['material_id' => $material->id, 'batch_no' => $batchNo],
                    [
                        'supplier' => 'Nhà cung cấp mẫu',
                        'expiry_date' => now()->addMonths(6 + $batchNumber)->toDateString(),
                        'qty_in' => $quantity,
                        'qty_remaining' => $quantity,
                    ],
                );

                if (! $batch->stockMovements()->exists()) {
                    $batch->stockMovements()->create([
                        'type' => 'in',
                        'qty' => $batch->qty_in,
                        'moved_at' => $batch->created_at,
                    ]);
                }
            }
        }

        $this->call(DemoProductionSeeder::class);
    }
}

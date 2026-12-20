<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Officer\StoreMaterialRequest;
use App\Http\Requests\Officer\UpdateMaterialRequest;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(): View
    {
        return view('catalog.index', [
            'title' => 'Quản lý vật tư nông nghiệp',
            'resource' => 'materials',
            'routePrefix' => 'officer',
            'canManage' => true,
            'canCreate' => true,
            'columns' => [
                ['label' => 'Tên vật tư', 'key' => 'name'],
                ['label' => 'Loại', 'key' => 'type', 'type' => 'material_type'],
                ['label' => 'Hoạt chất', 'key' => 'active_ingredient'],
                ['label' => 'Đơn vị', 'key' => 'unit'],
                ['label' => 'Cách ly (ngày)', 'key' => 'phi_days'],
                ['label' => 'Sử dụng', 'key' => 'is_allowed', 'type' => 'allowed'],
            ],
            'items' => Material::query()->orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('catalog.form', [
            'title' => 'Thêm vật tư',
            'submitLabel' => 'Lưu vật tư',
            'action' => route('officer.materials.store'),
            'method' => 'POST',
            'resource' => 'materials',
            'indexRoute' => route('officer.materials.index'),
            'fields' => $this->fields(),
        ]);
    }

    public function store(StoreMaterialRequest $request): RedirectResponse
    {
        Material::create($this->materialAttributes($request->validated()));

        return redirect()->route('officer.materials.index')->with('success', 'Đã thêm vật tư.');
    }

    public function edit(Material $material): View
    {
        return view('catalog.form', [
            'title' => 'Cập nhật vật tư',
            'submitLabel' => 'Lưu thay đổi',
            'action' => route('officer.materials.update', $material),
            'method' => 'PUT',
            'resource' => 'materials',
            'indexRoute' => route('officer.materials.index'),
            'record' => $material,
            'fields' => $this->fields(),
        ]);
    }

    public function update(UpdateMaterialRequest $request, Material $material): RedirectResponse
    {
        $material->update($this->materialAttributes($request->validated()));

        return redirect()->route('officer.materials.index')->with('success', 'Đã cập nhật vật tư.');
    }

    public function destroy(Material $material): RedirectResponse
    {
        if ($material->batches()->exists()) {
            return redirect()->route('officer.materials.index')
                ->with('error', 'Không thể xóa vật tư đang có lô trong kho.');
        }

        $material->delete();

        return redirect()->route('officer.materials.index')->with('success', 'Đã xóa vật tư.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function materialAttributes(array $attributes): array
    {
        if ($attributes['type'] === 'fertilizer') {
            $attributes['phi_days'] = null;
        }

        return $attributes;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Tên vật tư', 'required' => true],
            [
                'name' => 'type',
                'label' => 'Loại vật tư',
                'type' => 'select',
                'options' => ['fertilizer' => 'Phân bón', 'pesticide' => 'Thuốc bảo vệ thực vật'],
                'required' => true,
            ],
            ['name' => 'active_ingredient', 'label' => 'Hoạt chất'],
            ['name' => 'unit', 'label' => 'Đơn vị tính', 'required' => true],
            [
                'name' => 'phi_days',
                'label' => 'Thời gian cách ly (ngày)',
                'type' => 'number',
                'step' => '1',
                'min' => '0',
                'max' => '3650',
                'conditional' => 'pesticide',
            ],
            ['name' => 'is_allowed', 'label' => 'Được phép sử dụng', 'type' => 'checkbox', 'default' => true],
        ];
    }
}

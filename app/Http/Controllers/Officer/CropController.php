<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Officer\StoreCropRequest;
use App\Http\Requests\Officer\UpdateCropRequest;
use App\Models\Crop;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CropController extends Controller
{
    public function index(): View
    {
        return view('catalog.index', [
            'title' => 'Quản lý cây trồng',
            'resource' => 'crops',
            'routePrefix' => 'officer',
            'canManage' => true,
            'canCreate' => true,
            'columns' => [
                ['label' => 'Tên cây trồng', 'key' => 'name'],
            ],
            'items' => Crop::query()->orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('catalog.form', [
            'title' => 'Thêm cây trồng',
            'submitLabel' => 'Lưu cây trồng',
            'action' => route('officer.crops.store'),
            'method' => 'POST',
            'resource' => 'crops',
            'indexRoute' => route('officer.crops.index'),
            'fields' => $this->fields(),
        ]);
    }

    public function store(StoreCropRequest $request): RedirectResponse
    {
        Crop::create($request->validated());

        return redirect()->route('officer.crops.index')->with('success', 'Đã thêm cây trồng.');
    }

    public function edit(Crop $crop): View
    {
        return view('catalog.form', [
            'title' => 'Cập nhật cây trồng',
            'submitLabel' => 'Lưu thay đổi',
            'action' => route('officer.crops.update', $crop),
            'method' => 'PUT',
            'resource' => 'crops',
            'indexRoute' => route('officer.crops.index'),
            'record' => $crop,
            'fields' => $this->fields(),
        ]);
    }

    public function update(UpdateCropRequest $request, Crop $crop): RedirectResponse
    {
        $crop->update($request->validated());

        return redirect()->route('officer.crops.index')->with('success', 'Đã cập nhật cây trồng.');
    }

    public function destroy(Crop $crop): RedirectResponse
    {
        if ($crop->seasons()->exists()) {
            return redirect()->route('officer.crops.index')
                ->with('error', 'Không thể xóa cây trồng đang được sử dụng trong mùa vụ.');
        }

        $crop->delete();

        return redirect()->route('officer.crops.index')->with('success', 'Đã xóa cây trồng.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Tên cây trồng', 'required' => true],
        ];
    }
}

<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Officer\StorePlotRequest;
use App\Http\Requests\Officer\UpdatePlotRequest;
use App\Models\Farm;
use App\Models\Plot;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlotController extends Controller
{
    public function index(): View
    {
        return view('catalog.index', [
            'title' => 'Quản lý thửa đất',
            'resource' => 'plots',
            'routePrefix' => 'officer',
            'canManage' => true,
            'canCreate' => true,
            'columns' => [
                ['label' => 'Tên thửa đất', 'key' => 'name'],
                ['label' => 'Nông hộ', 'key' => 'farm.name'],
                ['label' => 'Diện tích (m²)', 'key' => 'area_m2', 'type' => 'area'],
                ['label' => 'Vị trí', 'key' => 'location'],
            ],
            'items' => Plot::query()
                ->with('farm:id,name')
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('catalog.form', [
            'title' => 'Thêm thửa đất',
            'submitLabel' => 'Lưu thửa đất',
            'action' => route('officer.plots.store'),
            'method' => 'POST',
            'resource' => 'plots',
            'indexRoute' => route('officer.plots.index'),
            'fields' => $this->fields(),
        ]);
    }

    public function store(StorePlotRequest $request): RedirectResponse
    {
        Plot::create($request->validated());

        return redirect()->route('officer.plots.index')->with('success', 'Đã thêm thửa đất.');
    }

    public function edit(Plot $plot): View
    {
        return view('catalog.form', [
            'title' => 'Cập nhật thửa đất',
            'submitLabel' => 'Lưu thay đổi',
            'action' => route('officer.plots.update', $plot),
            'method' => 'PUT',
            'resource' => 'plots',
            'indexRoute' => route('officer.plots.index'),
            'record' => $plot,
            'fields' => $this->fields(),
        ]);
    }

    public function update(UpdatePlotRequest $request, Plot $plot): RedirectResponse
    {
        $plot->update($request->validated());

        return redirect()->route('officer.plots.index')->with('success', 'Đã cập nhật thửa đất.');
    }

    public function destroy(Plot $plot): RedirectResponse
    {
        if ($plot->seasons()->exists()) {
            return redirect()->route('officer.plots.index')
                ->with('error', 'Không thể xóa thửa đất đang có mùa vụ.');
        }

        $plot->delete();

        return redirect()->route('officer.plots.index')->with('success', 'Đã xóa thửa đất.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fields(): array
    {
        return [
            [
                'name' => 'farm_id',
                'label' => 'Nông hộ',
                'type' => 'select',
                'options' => Farm::query()->orderBy('name')->pluck('name', 'id'),
                'required' => true,
            ],
            ['name' => 'name', 'label' => 'Tên thửa đất', 'required' => true],
            ['name' => 'area_m2', 'label' => 'Diện tích (m²)', 'type' => 'number', 'step' => '0.01', 'min' => '0.01', 'required' => true],
            ['name' => 'location', 'label' => 'Vị trí'],
        ];
    }
}

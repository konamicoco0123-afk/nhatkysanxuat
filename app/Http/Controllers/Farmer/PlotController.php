<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farmer\StorePlotRequest;
use App\Models\Plot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlotController extends Controller
{
    public function index(Request $request): View
    {
        return view('catalog.index', [
            'title' => 'Thửa đất của nông hộ',
            'resource' => 'plots',
            'routePrefix' => 'farmer',
            'canManage' => false,
            'canCreate' => true,
            'columns' => [
                ['label' => 'Tên thửa đất', 'key' => 'name'],
                ['label' => 'Diện tích (m²)', 'key' => 'area_m2', 'type' => 'area'],
                ['label' => 'Vị trí', 'key' => 'location'],
            ],
            'items' => Plot::query()
                ->visibleTo($request->user())
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('catalog.form', [
            'title' => 'Thêm thửa đất',
            'submitLabel' => 'Lưu thửa đất',
            'action' => route('farmer.plots.store'),
            'method' => 'POST',
            'resource' => 'plots',
            'indexRoute' => route('farmer.plots.index'),
            'fields' => [
                ['name' => 'name', 'label' => 'Tên thửa đất', 'required' => true],
                ['name' => 'area_m2', 'label' => 'Diện tích (m²)', 'type' => 'number', 'step' => '0.01', 'min' => '0.01', 'required' => true],
                ['name' => 'location', 'label' => 'Vị trí'],
            ],
        ]);
    }

    public function store(StorePlotRequest $request): RedirectResponse
    {
        $farm = $request->user()->farm;

        abort_if($farm === null, 403, 'Tài khoản chưa được gán vào nông hộ.');

        $farm->plots()->create($request->validated());

        return redirect()->route('farmer.plots.index')->with('success', 'Đã thêm thửa đất cho nông hộ.');
    }
}

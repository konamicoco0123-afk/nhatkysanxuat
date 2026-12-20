<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Officer\StoreFarmRequest;
use App\Http\Requests\Officer\UpdateFarmRequest;
use App\Models\Farm;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FarmController extends Controller
{
    public function index(): View
    {
        return view('catalog.index', [
            'title' => 'Quản lý nông hộ',
            'resource' => 'farms',
            'routePrefix' => 'officer',
            'canManage' => true,
            'canCreate' => true,
            'columns' => [
                ['label' => 'Tên nông hộ', 'key' => 'name'],
                ['label' => 'Địa chỉ', 'key' => 'address'],
                ['label' => 'Số điện thoại', 'key' => 'phone'],
                ['label' => 'Số thửa đất', 'key' => 'plots_count'],
                ['label' => 'Số tài khoản', 'key' => 'users_count'],
            ],
            'items' => Farm::query()
                ->withCount(['plots', 'users'])
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('catalog.form', [
            'title' => 'Thêm nông hộ',
            'submitLabel' => 'Lưu nông hộ',
            'action' => route('officer.farms.store'),
            'method' => 'POST',
            'resource' => 'farms',
            'indexRoute' => route('officer.farms.index'),
            'fields' => $this->fields(),
        ]);
    }

    public function store(StoreFarmRequest $request): RedirectResponse
    {
        Farm::create($request->validated());

        return redirect()->route('officer.farms.index')->with('success', 'Đã thêm nông hộ.');
    }

    public function edit(Farm $farm): View
    {
        return view('catalog.form', [
            'title' => 'Cập nhật nông hộ',
            'submitLabel' => 'Lưu thay đổi',
            'action' => route('officer.farms.update', $farm),
            'method' => 'PUT',
            'resource' => 'farms',
            'indexRoute' => route('officer.farms.index'),
            'record' => $farm,
            'fields' => $this->fields(),
        ]);
    }

    public function update(UpdateFarmRequest $request, Farm $farm): RedirectResponse
    {
        $farm->update($request->validated());

        return redirect()->route('officer.farms.index')->with('success', 'Đã cập nhật nông hộ.');
    }

    public function destroy(Farm $farm): RedirectResponse
    {
        if ($farm->plots()->exists() || $farm->users()->exists()) {
            return redirect()->route('officer.farms.index')
                ->with('error', 'Không thể xóa nông hộ đang có thửa đất hoặc tài khoản được liên kết.');
        }

        $farm->delete();

        return redirect()->route('officer.farms.index')->with('success', 'Đã xóa nông hộ.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Tên nông hộ', 'required' => true],
            ['name' => 'address', 'label' => 'Địa chỉ', 'type' => 'textarea'],
            ['name' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel'],
        ];
    }
}

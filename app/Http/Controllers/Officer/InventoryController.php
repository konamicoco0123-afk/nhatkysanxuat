<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Officer\StoreInventoryBatchRequest;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    public function index(): View
    {
        $lowStockMaterials = Material::query()
            ->whereRaw(
                '(SELECT COALESCE(SUM(qty_remaining), 0) FROM material_batches WHERE material_batches.material_id = materials.id) < ?',
                [10],
            )
            ->withSum('batches as qty_remaining_total', 'qty_remaining')
            ->orderBy('name')
            ->get();

        $expiryAlerts = MaterialBatch::query()
            ->with('material:id,name,unit')
            ->where('qty_remaining', '>', 0)
            ->whereDate('expiry_date', '<=', today()->addDays(30))
            ->orderBy('expiry_date')
            ->limit(20)
            ->get();

        foreach ($expiryAlerts as $batch) {
            $batch->setAttribute('expiry_status', $this->inventoryService->expiryStatus($batch));
        }

        return view('inventory.index', [
            'materials' => Material::query()
                ->withSum('batches as qty_remaining_total', 'qty_remaining')
                ->withCount('batches')
                ->orderBy('name')
                ->paginate(10),
            'lowStockMaterials' => $lowStockMaterials,
            'expiryAlerts' => $expiryAlerts,
        ]);
    }

    public function receive(): View
    {
        return view('inventory.receive', [
            'materials' => Material::query()->orderBy('name')->get(['id', 'name', 'unit', 'type']),
            'minimumExpiryDate' => today()->toDateString(),
        ]);
    }

    public function store(StoreInventoryBatchRequest $request): RedirectResponse
    {
        $batch = $this->inventoryService->receive($request->validated());

        return redirect()
            ->route('officer.inventory.materials.show', $batch->material_id)
            ->with('success', 'Đã nhập kho và ghi nhận phiếu nhập.');
    }

    public function show(Material $material): View
    {
        $batches = $material->batches()
            ->with('material:id,name,unit')
            ->orderBy('expiry_date')
            ->orderBy('batch_no')
            ->paginate(15);

        foreach ($batches as $batch) {
            $batch->setAttribute('expiry_status', $this->inventoryService->expiryStatus($batch));
        }

        return view('inventory.show', [
            'material' => $material,
            'batches' => $batches,
        ]);
    }

    public function movements(): View
    {
        return view('inventory.movements', [
            'movements' => StockMovement::query()
                ->with(['materialBatch.material', 'diaryEvent'])
                ->orderByDesc('moved_at')
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }
}

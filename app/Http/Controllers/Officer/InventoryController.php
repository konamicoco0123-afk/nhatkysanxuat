<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Officer\StoreInventoryBatchRequest;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    public function index(): View
    {
        $lowStockMaterials = Material::query()
            ->lowOnUnexpiredStock(10)
            ->orderBy('name')
            ->get();

        $expiryAlerts = MaterialBatch::query()
            ->with('material:id,name,unit')
            ->where('qty_remaining', '>', 0)
            ->whereDate('expiry_date', '<=', today()->addDays(30))
            ->orderBy('expiry_date')
            ->paginate(15, ['*'], 'expiry_page')
            ->withQueryString();

        foreach ($expiryAlerts as $batch) {
            $batch->setAttribute('expiry_status', $this->inventoryService->expiryStatus($batch));
        }

        return view('inventory.index', [
            'materials' => Material::query()
                ->withUnexpiredStock()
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

    public function exportStock(): StreamedResponse
    {
        $today = today();

        return $this->streamCsv(
            'ton-kho-vat-tu-'.now()->format('Ymd').'.csv',
            [
                'Tên vật tư',
                'Loại',
                'Hoạt chất',
                'Đơn vị',
                'Thời gian cách ly (ngày)',
                'Được phép sử dụng',
                'Số lô',
                'Tồn còn hạn',
                'Tổng tồn vật tư (mọi lô)',
            ],
            function (mixed $stream) use ($today): void {
                Material::query()
                    ->withUnexpiredStock()
                    ->withSum('batches', 'qty_remaining')
                    ->with(['batches' => fn ($query) => $query
                        ->select(['id', 'material_id', 'batch_no', 'expiry_date', 'qty_remaining'])
                        ->orderBy('batch_no')])
                    ->orderBy('id')
                    ->chunkById(100, function (Collection $materials) use ($stream, $today): void {
                        foreach ($materials as $material) {
                            $totalStock = (float) ($material->batches_sum_qty_remaining ?? 0);

                            if ($material->batches->isEmpty()) {
                                $this->writeCsvRow($stream, [
                                    $material->name,
                                    $material->type === 'pesticide' ? 'Thuốc BVTV' : 'Phân bón',
                                    $material->active_ingredient,
                                    $material->unit,
                                    $material->phi_days,
                                    $material->is_allowed ? 'Có' : 'Không',
                                    '',
                                    '0.000',
                                    number_format($totalStock, 3, '.', ''),
                                ]);

                                continue;
                            }

                            foreach ($material->batches as $batch) {
                                $unexpiredStock = $batch->expiry_date->greaterThanOrEqualTo($today)
                                    ? (float) $batch->qty_remaining
                                    : 0;

                                $this->writeCsvRow($stream, [
                                    $material->name,
                                    $material->type === 'pesticide' ? 'Thuốc BVTV' : 'Phân bón',
                                    $material->active_ingredient,
                                    $material->unit,
                                    $material->phi_days,
                                    $material->is_allowed ? 'Có' : 'Không',
                                    $batch->batch_no,
                                    number_format($unexpiredStock, 3, '.', ''),
                                    number_format($totalStock, 3, '.', ''),
                                ]);
                            }
                        }
                    });
            },
        );
    }

    public function exportMovements(): StreamedResponse
    {
        return $this->streamCsv(
            'lich-su-kho-'.now()->format('Ymd').'.csv',
            [
                'Thời điểm',
                'Vật tư',
                'Mã lô',
                'Loại phiếu',
                'Số lượng',
                'Đơn vị',
                'Nhật ký liên quan',
            ],
            function (mixed $stream): void {
                StockMovement::query()
                    ->with([
                        'materialBatch:id,material_id,batch_no',
                        'materialBatch.material:id,name,unit',
                    ])
                    ->orderBy('id')
                    ->chunkById(500, function (Collection $movements) use ($stream): void {
                        foreach ($movements as $movement) {
                            $this->writeCsvRow($stream, [
                                $movement->moved_at->format('d/m/Y H:i'),
                                $movement->materialBatch?->material?->name ?? '',
                                $movement->materialBatch?->batch_no ?? '',
                                $movement->type === 'in' ? 'Nhập' : 'Xuất',
                                number_format((float) $movement->qty, 3, '.', ''),
                                $movement->materialBatch?->material?->unit ?? '',
                                $movement->diary_event_id === null ? '' : '#'.$movement->diary_event_id,
                            ]);
                        }
                    });
            },
        );
    }

    /**
     * @param  list<string>  $headers
     */
    private function streamCsv(string $filename, array $headers, Closure $writeRows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $writeRows): void {
            $stream = fopen('php://output', 'w');

            if ($stream === false) {
                throw new RuntimeException('Không thể mở luồng xuất CSV.');
            }

            if (fwrite($stream, "\xEF\xBB\xBF") !== 3) {
                throw new RuntimeException('Không thể ghi mã hóa UTF-8 cho tệp CSV.');
            }

            try {
                $this->writeCsvRow($stream, $headers);
                $writeRows($stream);
            } finally {
                fclose($stream);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  resource  $stream
     * @param  list<string|int|float|null>  $values
     */
    private function writeCsvRow(mixed $stream, array $values): void
    {
        if (! is_resource($stream)) {
            throw new RuntimeException('Luồng xuất CSV không hợp lệ.');
        }

        $values = array_map(fn (string|int|float|null $value): string|int|float|null => (
            is_string($value) && preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value
        ), $values);

        if (fputcsv($stream, $values, ',', '"', '') === false) {
            throw new RuntimeException('Không thể ghi dữ liệu CSV.');
        }
    }
}

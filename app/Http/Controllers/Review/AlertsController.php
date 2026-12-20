<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Models\DiaryEvent;
use App\Models\Material;
use App\Models\MaterialBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class AlertsController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 10;

    public function index(): View
    {
        $expiredBatches = MaterialBatch::query()
            ->with('material:id,name,unit')
            ->where('qty_remaining', '>', 0)
            ->whereDate('expiry_date', '<', today()->toDateString())
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->paginate(15, ['*'], 'expired_page')
            ->withQueryString();

        $lowStockMaterials = Material::query()
            ->whereRaw(
                '(SELECT COALESCE(SUM(qty_remaining), 0) FROM material_batches WHERE material_batches.material_id = materials.id) < ?',
                [self::LOW_STOCK_THRESHOLD],
            )
            ->withSum('batches as qty_remaining_total', 'qty_remaining')
            ->orderBy('name')
            ->paginate(15, ['*'], 'low_stock_page')
            ->withQueryString();

        $disallowedEvents = DiaryEvent::query()
            ->with([
                'season.plot.farm:id,name',
                'season.crop:id,name',
                'materialBatch.material:id,name,unit,is_allowed',
            ])
            ->whereIn('type', ['fertilizing', 'spraying'])
            ->whereHas('materialBatch.material', fn (Builder $query): Builder => $query->where('is_allowed', false))
            ->orderByDesc('event_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'disallowed_page')
            ->withQueryString();

        return view('review.alerts.index', [
            'expiredBatches' => $expiredBatches,
            'lowStockMaterials' => $lowStockMaterials,
            'disallowedEvents' => $disallowedEvents,
            'lowStockThreshold' => self::LOW_STOCK_THRESHOLD,
        ]);
    }
}

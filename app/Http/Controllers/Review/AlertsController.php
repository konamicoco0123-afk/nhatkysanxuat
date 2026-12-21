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

        $expiringBatches = MaterialBatch::query()
            ->with('material:id,name,unit')
            ->where('qty_remaining', '>', 0)
            ->whereDate('expiry_date', '>=', today()->toDateString())
            ->whereDate('expiry_date', '<=', today()->addDays(30)->toDateString())
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->paginate(15, ['*'], 'expiring_page')
            ->withQueryString();

        $lowStockMaterials = Material::query()
            ->lowOnUnexpiredStock(self::LOW_STOCK_THRESHOLD)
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
            'expiringBatches' => $expiringBatches,
            'lowStockMaterials' => $lowStockMaterials,
            'disallowedEvents' => $disallowedEvents,
            'lowStockThreshold' => self::LOW_STOCK_THRESHOLD,
        ]);
    }
}

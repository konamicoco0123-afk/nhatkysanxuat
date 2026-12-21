<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DiaryEvent;
use App\Models\Farm;
use App\Models\HarvestLot;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Plot;
use App\Models\Season;
use App\Models\SeasonInspection;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $route = match ($user->role) {
            'farmer' => 'farmer.dashboard',
            'officer' => 'officer.dashboard',
            'inspector' => 'inspector.dashboard',
            default => abort(403),
        };

        return redirect()->route($route);
    }

    public function farmer(Request $request): View
    {
        $user = $this->authenticatedUser($request);
        $plots = Plot::query()
            ->visibleTo($user)
            ->withCount('seasons')
            ->orderBy('name')
            ->get();
        $harvestStats = HarvestLot::query()
            ->visibleTo($user)
            ->selectRaw('COUNT(*) as total_lots, COALESCE(SUM(quantity_kg), 0) as total_quantity_kg')
            ->first();

        return view('dashboards.farmer', [
            'farm' => Farm::query()->visibleTo($user)->first(),
            'plots' => $plots,
            'plotCount' => $plots->count(),
            'activeSeasonCount' => Season::query()->visibleTo($user)->where('status', 'active')->count(),
            'closedSeasonCount' => Season::query()->visibleTo($user)->where('status', 'closed')->count(),
            'harvestStats' => $harvestStats,
            'recentActivities' => DiaryEvent::query()
                ->visibleTo($user)
                ->with([
                    'season:id,plot_id,crop_id',
                    'season.crop:id,name',
                    'user:id,name',
                ])
                ->orderByDesc('event_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }

    public function officer(): View
    {
        $harvestStats = HarvestLot::query()
            ->selectRaw('COUNT(*) as total_lots, COALESCE(SUM(quantity_kg), 0) as total_quantity_kg')
            ->first();
        $today = today()->toDateString();
        $thirtyDaysFromNow = today()->addDays(30)->toDateString();

        return view('dashboards.officer', [
            'farmCount' => Farm::query()->count(),
            'plotCount' => Plot::query()->count(),
            'activeSeasonCount' => Season::query()->where('status', 'active')->count(),
            'harvestStats' => $harvestStats,
            'lowStockCount' => Material::query()->lowOnUnexpiredStock(10)->count(),
            'expiredBatchCount' => MaterialBatch::query()
                ->where('qty_remaining', '>', 0)
                ->whereDate('expiry_date', '<', $today)
                ->count(),
            'expiringBatchCount' => MaterialBatch::query()
                ->where('qty_remaining', '>', 0)
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $thirtyDaysFromNow)
                ->count(),
            'recentSeasons' => Season::query()
                ->with(['plot.farm:id,name', 'crop:id,name'])
                ->orderByDesc('started_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'lowStockMaterials' => Material::query()
                ->lowOnUnexpiredStock(10)
                ->orderBy('name')
                ->limit(3)
                ->get(),
            'expiredBatches' => MaterialBatch::query()
                ->with('material:id,name,unit')
                ->where('qty_remaining', '>', 0)
                ->whereDate('expiry_date', '<', $today)
                ->orderBy('expiry_date')
                ->limit(3)
                ->get(),
            'expiringBatches' => MaterialBatch::query()
                ->with('material:id,name,unit')
                ->where('qty_remaining', '>', 0)
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $thirtyDaysFromNow)
                ->orderBy('expiry_date')
                ->limit(3)
                ->get(),
            'cropHarvests' => HarvestLot::query()
                ->join('seasons', 'harvest_lots.season_id', '=', 'seasons.id')
                ->join('crops', 'seasons.crop_id', '=', 'crops.id')
                ->select('crops.id', 'crops.name')
                ->selectRaw('SUM(harvest_lots.quantity_kg) as quantity_kg')
                ->groupBy('crops.id', 'crops.name')
                ->orderByDesc('quantity_kg')
                ->limit(6)
                ->get(),
        ]);
    }

    public function inspector(): View
    {
        $seasonStats = Season::query()
            ->selectRaw(
                'COUNT(*) as total_seasons, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as active_seasons, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as closed_seasons',
                ['active', 'closed'],
            )
            ->first();
        $harvestStats = HarvestLot::query()
            ->selectRaw('COUNT(*) as total_lots, COALESCE(SUM(quantity_kg), 0) as total_quantity_kg')
            ->first();

        return view('dashboards.inspector', [
            'seasonStats' => $seasonStats,
            'harvestStats' => $harvestStats,
            'expiredBatchCount' => MaterialBatch::query()
                ->where('qty_remaining', '>', 0)
                ->whereDate('expiry_date', '<', today()->toDateString())
                ->count(),
            'lowStockCount' => Material::query()->lowOnUnexpiredStock(10)->count(),
            'disallowedEventCount' => DiaryEvent::query()
                ->whereIn('type', ['fertilizing', 'spraying'])
                ->whereHas('materialBatch.material', fn ($query) => $query->where('is_allowed', false))
                ->count(),
            'recentAuditCount' => AuditLog::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'inspectionCount' => SeasonInspection::query()->count(),
            'recentAuditLogs' => AuditLog::query()
                ->with('user:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'recentSeasons' => Season::query()
                ->with(['plot.farm:id,name', 'crop:id,name'])
                ->orderByDesc('started_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}

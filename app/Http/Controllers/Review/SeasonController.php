<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Models\Crop;
use App\Models\DiaryEvent;
use App\Models\Farm;
use App\Models\HarvestLot;
use App\Models\Season;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SeasonController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'farm_id' => ['nullable', 'integer', 'exists:farms,id'],
            'crop_id' => ['nullable', 'integer', 'exists:crops,id'],
            'status' => ['nullable', 'string', Rule::in(['active', 'closed'])],
        ]);

        $seasons = Season::query()
            ->with(['plot.farm:id,name', 'crop:id,name'])
            ->withCount('diaryEvents')
            ->when($filters['farm_id'] ?? null, fn (Builder $query, string $farmId): Builder => $query
                ->whereHas('plot', fn (Builder $plotQuery): Builder => $plotQuery->where('farm_id', $farmId)))
            ->when($filters['crop_id'] ?? null, fn (Builder $query, string $cropId): Builder => $query->where('crop_id', $cropId))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('review.seasons.index', [
            'seasons' => $seasons,
            'farms' => Farm::query()->orderBy('name')->get(['id', 'name']),
            'crops' => Crop::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function show(Season $season): View
    {
        $season->load([
            'plot.farm:id,name',
            'crop:id,name',
            'diaryEvents' => fn (HasMany $query): HasMany => $query
                ->with(['materialBatch.material:id,name,unit,is_allowed', 'user:id,name'])
                ->orderByDesc('event_at')
                ->orderByDesc('id'),
            'harvestLots' => fn (HasMany $query): HasMany => $query
                ->orderByDesc('harvested_at')
                ->orderByDesc('id'),
            'inspections' => fn (HasMany $query): HasMany => $query
                ->with('inspector:id,name')
                ->orderByDesc('inspected_at')
                ->orderByDesc('id'),
        ]);

        $timeline = $season->diaryEvents
            ->concat($season->harvestLots)
            ->sortByDesc(fn (DiaryEvent|HarvestLot $activity): int => (
                $activity instanceof DiaryEvent ? $activity->event_at : $activity->harvested_at
            )->getTimestamp())
            ->values();

        return view('review.seasons.show', [
            'season' => $season,
            'timeline' => $timeline,
        ]);
    }
}

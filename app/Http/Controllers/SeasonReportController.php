<?php

namespace App\Http\Controllers;

use App\Models\Season;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeasonReportController extends Controller
{
    public function farmer(Request $request, Season $season): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $season = Season::query()
            ->visibleTo($user)
            ->whereKey($season->getKey())
            ->firstOrFail();

        return $this->renderReport($season);
    }

    public function review(Season $season): View
    {
        return $this->renderReport($season);
    }

    private function renderReport(Season $season): View
    {
        $season->load([
            'plot.farm:id,name,address',
            'crop:id,name',
            'diaryEvents' => fn (HasMany $query): HasMany => $query
                ->with([
                    'materialBatch:id,material_id,batch_no',
                    'materialBatch.material:id,name,unit',
                    'user:id,name',
                ])
                ->orderBy('event_at')
                ->orderBy('id'),
            'harvestLots' => fn (HasMany $query): HasMany => $query
                ->orderBy('harvested_at')
                ->orderBy('id'),
            'inspections' => fn (HasMany $query): HasMany => $query
                ->with('inspector:id,name')
                ->orderByDesc('inspected_at')
                ->orderByDesc('id'),
        ]);

        return view('reports.season', [
            'season' => $season,
            'totalHarvestKg' => $season->harvestLots->sum('quantity_kg'),
        ]);
    }
}

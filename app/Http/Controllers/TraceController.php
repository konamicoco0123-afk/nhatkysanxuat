<?php

namespace App\Http\Controllers;

use App\Models\HarvestLot;
use Illuminate\View\View;

class TraceController extends Controller
{
    public function show(string $lotCode): View
    {
        $harvestLot = HarvestLot::query()
            ->with([
                'season.crop:id,name',
                'season.plot:id,farm_id,name,location',
                'season.plot.farm:id,name',
                'season.diaryEvents' => fn ($query) => $query
                    ->with('materialBatch.material:id,name,unit,type')
                    ->orderBy('event_at')
                    ->orderBy('id'),
            ])
            ->where('lot_code', $lotCode)
            ->firstOrFail();

        $events = $harvestLot->season->diaryEvents;

        return view('trace.show', [
            'harvestLot' => $harvestLot,
            'season' => $harvestLot->season,
            'sowingEvent' => $events->firstWhere('type', 'sowing'),
            'materialEvents' => $events
                ->whereIn('type', ['fertilizing', 'spraying'])
                ->filter(fn ($event) => $event->materialBatch !== null)
                ->values(),
        ]);
    }
}

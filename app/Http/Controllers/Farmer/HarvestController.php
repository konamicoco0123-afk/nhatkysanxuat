<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farmer\StoreHarvestLotRequest;
use App\Models\HarvestLot;
use App\Models\Season;
use App\Services\HarvestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class HarvestController extends Controller
{
    public function __construct(private HarvestService $harvestService) {}

    public function create(Request $request, Season $season): View
    {
        $season = $this->ownedSeason($request, $season);
        abort_if($season->status !== 'active', 404);
        Gate::authorize('create', [HarvestLot::class, $season]);

        return view('harvest_lots.create', [
            'season' => $season,
            'withholdingPeriod' => $this->harvestService->withholdingPeriod($season),
        ]);
    }

    public function store(StoreHarvestLotRequest $request, Season $season): RedirectResponse
    {
        $season = $this->ownedSeason($request, $season);
        $harvestLot = $this->harvestService->create($season, $request->user(), $request->validated());

        return redirect()
            ->route('farmer.seasons.harvest-lots.show', [$season, $harvestLot])
            ->with('success', 'Đã tạo lô thu hoạch và mã truy xuất.');
    }

    public function show(Request $request, Season $season, HarvestLot $harvestLot): View
    {
        $season = $this->ownedSeason($request, $season);
        $harvestLot = $season->harvestLots()
            ->with(['season.crop:id,name', 'season.plot.farm:id,name'])
            ->findOrFail($harvestLot->id);
        $traceUrl = route('trace.show', ['lotCode' => $harvestLot->lot_code]);

        return view('harvest_lots.show', [
            'season' => $season,
            'harvestLot' => $harvestLot,
            'traceUrl' => $traceUrl,
            'qrCodeSvg' => new HtmlString(
                QrCode::format('svg')->size(150)->margin(1)->generate($traceUrl),
            ),
        ]);
    }

    private function ownedSeason(Request $request, Season $season): Season
    {
        return Season::query()
            ->visibleTo($request->user())
            ->with(['plot:id,name,farm_id', 'crop:id,name'])
            ->findOrFail($season->id);
    }
}

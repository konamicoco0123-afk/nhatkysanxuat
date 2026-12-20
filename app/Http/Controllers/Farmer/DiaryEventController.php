<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farmer\StoreDiaryEventRequest;
use App\Http\Requests\Farmer\UpdateDiaryEventRequest;
use App\Models\DiaryEvent;
use App\Models\MaterialBatch;
use App\Models\Season;
use App\Services\DiaryService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiaryEventController extends Controller
{
    public function __construct(private DiaryService $diaryService) {}

    public function create(Request $request, Season $season): View
    {
        $season = $this->ownedSeason($request, $season);
        $this->ensureSeasonAcceptsDiary($season);

        return view('diary_events.form', [
            'season' => $season,
            'event' => null,
            'batches' => $this->availableBatches(),
        ]);
    }

    public function store(StoreDiaryEventRequest $request, Season $season): RedirectResponse
    {
        $season = $this->ownedSeason($request, $season);
        $this->diaryService->create($season, $request->user(), $request->validated());

        return redirect()
            ->route('farmer.seasons.show', $season)
            ->with('success', 'Đã ghi nhận hoạt động sản xuất.');
    }

    public function edit(Request $request, Season $season, DiaryEvent $event): View
    {
        $season = $this->ownedSeason($request, $season);
        $this->ensureSeasonAcceptsDiary($season);
        $event = $season->diaryEvents()->with('materialBatch.material')->findOrFail($event->id);

        return view('diary_events.form', [
            'season' => $season,
            'event' => $event,
            'batches' => $this->availableBatches(),
        ]);
    }

    public function update(
        UpdateDiaryEventRequest $request,
        Season $season,
        DiaryEvent $event,
    ): RedirectResponse {
        $season = $this->ownedSeason($request, $season);
        $this->diaryService->update($season, $event, $request->user(), $request->validated());

        return redirect()
            ->route('farmer.seasons.show', $season)
            ->with('success', 'Đã cập nhật nhật ký sản xuất.');
    }

    public function destroy(Request $request, Season $season, DiaryEvent $event): RedirectResponse
    {
        $season = $this->ownedSeason($request, $season);
        $this->diaryService->delete($season, $event, $request->user());

        return redirect()
            ->route('farmer.seasons.show', $season)
            ->with('success', 'Đã xóa mềm sự kiện và hoàn lại vật tư vào kho.');
    }

    private function ownedSeason(Request $request, Season $season): Season
    {
        return Season::query()
            ->visibleTo($request->user())
            ->with(['plot:id,name,farm_id', 'crop:id,name'])
            ->findOrFail($season->id);
    }

    private function ensureSeasonAcceptsDiary(Season $season): void
    {
        abort_if($season->status !== 'active' || $season->harvestLots()->exists(), 404);
    }

    /**
     * @return Collection<int, MaterialBatch>
     */
    private function availableBatches(): Collection
    {
        return MaterialBatch::query()
            ->with('material:id,name,type,unit,is_allowed')
            ->where('qty_remaining', '>', 0)
            ->whereDate('expiry_date', '>=', today())
            ->whereHas('material', fn ($query) => $query->where('is_allowed', true))
            ->orderBy('expiry_date')
            ->orderBy('batch_no')
            ->get();
    }
}

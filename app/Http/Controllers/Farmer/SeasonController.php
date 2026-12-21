<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farmer\StoreSeasonRequest;
use App\Models\Crop;
use App\Models\Season;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SeasonController extends Controller
{
    public function index(Request $request): View
    {
        return view('seasons.index', [
            'seasons' => Season::query()
                ->visibleTo($request->user())
                ->with(['plot:id,name,farm_id', 'crop:id,name'])
                ->withCount('diaryEvents')
                ->orderByDesc('started_at')
                ->paginate(10),
        ]);
    }

    public function create(Request $request): View
    {
        $farm = $request->user()->farm;

        abort_if($farm === null, 403, 'Tài khoản chưa được gán vào nông hộ.');

        return view('seasons.create', [
            'plots' => $farm->plots()->orderBy('name')->get(['id', 'name']),
            'crops' => Crop::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreSeasonRequest $request): RedirectResponse
    {
        $farm = $request->user()->farm;

        abort_if($farm === null, 403, 'Tài khoản chưa được gán vào nông hộ.');

        $attributes = $request->validated();
        $plot = $farm->plots()->findOrFail($attributes['plot_id']);
        $season = $plot->seasons()->create([
            'crop_id' => $attributes['crop_id'],
            'started_at' => $attributes['started_at'],
            'status' => 'active',
        ]);

        return redirect()
            ->route('farmer.seasons.show', $season)
            ->with('success', 'Đã tạo mùa vụ.');
    }

    public function close(Request $request, Season $season): RedirectResponse
    {
        $closedSeason = DB::transaction(function () use ($request, $season): Season {
            $season = Season::query()
                ->visibleTo($request->user())
                ->whereKey($season->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($season->status !== 'active') {
                throw ValidationException::withMessages([
                    'season' => 'Mùa vụ này đã được đóng.',
                ]);
            }

            $season->update([
                'status' => 'closed',
                'ended_at' => today()->toDateString(),
            ]);

            return $season;
        });

        return redirect()
            ->route('farmer.seasons.show', $closedSeason)
            ->with('success', 'Đã đóng mùa vụ. Các thao tác ghi nhật ký mới đã bị khóa.');
    }

    public function show(Request $request, Season $season): View
    {
        $season = Season::query()
            ->visibleTo($request->user())
            ->with([
                'plot:id,name,farm_id',
                'crop:id,name',
                'diaryEvents' => fn ($query) => $query
                    ->with(['materialBatch.material', 'user:id,name'])
                    ->orderByDesc('event_at')
                    ->orderByDesc('id'),
                'harvestLots' => fn ($query) => $query->orderByDesc('harvested_at'),
                'inspections' => fn ($query) => $query
                    ->with('inspector:id,name')
                    ->orderByDesc('inspected_at')
                    ->orderByDesc('id'),
            ])
            ->findOrFail($season->id);

        return view('seasons.show', ['season' => $season]);
    }
}

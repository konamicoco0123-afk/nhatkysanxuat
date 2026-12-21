<?php

namespace App\Http\Controllers\Inspector;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inspector\StoreSeasonInspectionRequest;
use App\Models\Season;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SeasonInspectionController extends Controller
{
    public function store(StoreSeasonInspectionRequest $request, Season $season): RedirectResponse
    {
        $inspector = $request->user();

        abort_unless($inspector instanceof User, 403);

        DB::transaction(function () use ($request, $season, $inspector): void {
            $season->inspections()->create([
                ...$request->validated(),
                'inspector_id' => $inspector->id,
            ]);
        });

        return redirect()
            ->route('review.seasons.show', $season)
            ->with('success', 'Đã lưu biên bản kiểm định mùa vụ.');
    }
}

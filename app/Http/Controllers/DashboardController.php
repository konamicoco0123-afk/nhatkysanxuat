<?php

namespace App\Http\Controllers;

use App\Models\Farm;
use App\Models\Plot;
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

        return view('dashboards.farmer', [
            'farm' => Farm::query()->visibleTo($user)->first(),
            'plots' => Plot::query()
                ->visibleTo($user)
                ->withCount('seasons')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function officer(): View
    {
        return view('dashboards.officer');
    }

    public function inspector(): View
    {
        return view('dashboards.inspector');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}

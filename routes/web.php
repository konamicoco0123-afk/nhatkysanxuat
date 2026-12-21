<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Farmer\DiaryEventController;
use App\Http\Controllers\Farmer\HarvestController;
use App\Http\Controllers\Farmer\PlotController as FarmerPlotController;
use App\Http\Controllers\Farmer\SeasonController;
use App\Http\Controllers\Inspector\SeasonInspectionController;
use App\Http\Controllers\Officer\CropController;
use App\Http\Controllers\Officer\FarmController;
use App\Http\Controllers\Officer\InventoryController;
use App\Http\Controllers\Officer\MaterialController;
use App\Http\Controllers\Officer\PlotController as OfficerPlotController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Review\AlertsController;
use App\Http\Controllers\Review\AuditLogController;
use App\Http\Controllers\Review\SeasonController as ReviewSeasonController;
use App\Http\Controllers\SeasonReportController;
use App\Http\Controllers\TraceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::get('/truy-xuat/{lotCode}', [TraceController::class, 'show'])->name('trace.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('farmer')->name('farmer.')->middleware('role:farmer')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'farmer'])->name('dashboard');
        Route::resource('seasons', SeasonController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('/seasons/{season}/report', [SeasonReportController::class, 'farmer'])->name('seasons.report');
        Route::post('/seasons/{season}/close', [SeasonController::class, 'close'])->name('seasons.close');
        Route::get('/seasons/{season}/events/create', [DiaryEventController::class, 'create'])->name('seasons.events.create');
        Route::post('/seasons/{season}/events', [DiaryEventController::class, 'store'])->name('seasons.events.store');
        Route::get('/seasons/{season}/events/{event}/edit', [DiaryEventController::class, 'edit'])->name('seasons.events.edit');
        Route::put('/seasons/{season}/events/{event}', [DiaryEventController::class, 'update'])->name('seasons.events.update');
        Route::delete('/seasons/{season}/events/{event}', [DiaryEventController::class, 'destroy'])->name('seasons.events.destroy');
        Route::get('/seasons/{season}/harvest-lots/create', [HarvestController::class, 'create'])->name('seasons.harvest-lots.create');
        Route::post('/seasons/{season}/harvest-lots', [HarvestController::class, 'store'])->name('seasons.harvest-lots.store');
        Route::get('/seasons/{season}/harvest-lots/{harvestLot}', [HarvestController::class, 'show'])->name('seasons.harvest-lots.show');
    });

    Route::prefix('officer')->name('officer.')->middleware('role:officer')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'officer'])->name('dashboard');
        Route::resource('farms', FarmController::class)->except('show');
        Route::resource('plots', OfficerPlotController::class)->except('show');
        Route::resource('crops', CropController::class)->except('show');
        Route::resource('materials', MaterialController::class)->except('show');
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/export-stock', [InventoryController::class, 'exportStock'])->name('inventory.export-stock');
        Route::get('/inventory/export-movements', [InventoryController::class, 'exportMovements'])->name('inventory.export-movements');
        Route::get('/inventory/receive', [InventoryController::class, 'receive'])->name('inventory.receive');
        Route::post('/inventory/receive', [InventoryController::class, 'store'])->name('inventory.store');
        Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
        Route::get('/inventory/materials/{material}', [InventoryController::class, 'show'])->name('inventory.materials.show');
    });

    Route::prefix('inspector')->name('inspector.')->middleware('role:inspector')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'inspector'])->name('dashboard');
        Route::post('/seasons/{season}/inspections', [SeasonInspectionController::class, 'store'])->name('seasons.inspections.store');
    });

    Route::prefix('review')->name('review.')->middleware('role:officer,inspector')->group(function () {
        Route::get('/seasons', [ReviewSeasonController::class, 'index'])->name('seasons.index');
        Route::get('/seasons/{season}', [ReviewSeasonController::class, 'show'])->name('seasons.show');
        Route::get('/seasons/{season}/report', [SeasonReportController::class, 'review'])->name('seasons.report');
        Route::get('/alerts', [AlertsController::class, 'index'])->name('alerts.index');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    Route::prefix('farmer')->name('farmer.')->middleware('role:farmer')->group(function () {
        Route::resource('plots', FarmerPlotController::class)->only(['index', 'create', 'store']);
    });

    Route::middleware('role:farmer,officer,inspector')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});

require __DIR__.'/auth.php';

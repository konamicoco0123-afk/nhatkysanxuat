<?php

namespace App\Providers;

use App\Models\Crop;
use App\Models\DiaryEvent;
use App\Models\Farm;
use App\Models\HarvestLot;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Plot;
use App\Models\Season;
use App\Models\SeasonInspection;
use App\Models\StockMovement;
use App\Observers\AuditLogObserver;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Crop::observe(AuditLogObserver::class);
        DiaryEvent::observe(AuditLogObserver::class);
        Farm::observe(AuditLogObserver::class);
        HarvestLot::observe(AuditLogObserver::class);
        Material::observe(AuditLogObserver::class);
        MaterialBatch::observe(AuditLogObserver::class);
        Plot::observe(AuditLogObserver::class);
        Season::observe(AuditLogObserver::class);
        SeasonInspection::observe(AuditLogObserver::class);
        StockMovement::observe(AuditLogObserver::class);
    }
}

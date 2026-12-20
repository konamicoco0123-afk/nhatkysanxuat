<?php

namespace App\Providers;

use App\Models\DiaryEvent;
use App\Observers\DiaryEventObserver;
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
        DiaryEvent::observe(DiaryEventObserver::class);
    }
}

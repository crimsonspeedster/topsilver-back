<?php

namespace App\Nova\Tools;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Nova;

class CacheClearServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Nova::router(['nova', 'nova.auth'], 'cache-clear')
            ->group(base_path('nova-components/CacheClear/routes/inertia.php'));

        Route::middleware(['nova', 'nova.auth'])
            ->prefix('nova-vendor/cache-clear')
            ->group(base_path('nova-components/CacheClear/routes/api.php'));
    }
}

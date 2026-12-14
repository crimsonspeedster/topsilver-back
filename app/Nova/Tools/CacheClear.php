<?php

namespace App\Nova\Tools;

use Illuminate\Http\Request;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Nova;
use Laravel\Nova\Tool;

class CacheClear extends Tool
{
    public function boot(): void
    {
        Nova::mix('cache-clear', __DIR__.'/../../../nova-components/CacheClear/dist/mix-manifest.json');
    }

    public function menu(Request $request): MenuSection
    {
        return MenuSection::make('Очистка кэша')
            ->path('/cache-clear')
            ->icon('refresh');
    }
}

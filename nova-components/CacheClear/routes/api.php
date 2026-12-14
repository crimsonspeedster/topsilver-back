<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::post('/clear', function () {
    abort_unless(request()->user()?->canAccessNovaGeneralSettings(), 403);

    Artisan::call('optimize:clear');

    return response()->json(['message' => 'Кэш проекта очищен.']);
});

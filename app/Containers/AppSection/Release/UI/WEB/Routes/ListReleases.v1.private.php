<?php

use App\Containers\AppSection\Release\UI\WEB\Controllers\ListReleasesController;
use Illuminate\Support\Facades\Route;

Route::get('settings/releases', ListReleasesController::class)
    ->name('settings.releases.index')
    ->middleware(['auth:web']);

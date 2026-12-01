<?php

use App\Containers\AppSection\Release\UI\WEB\Controllers\UpdateReleaseController;
use Illuminate\Support\Facades\Route;

Route::patch('settings/releases/{release}', UpdateReleaseController::class)
    ->name('settings.releases.update')
    ->middleware(['auth:web']);

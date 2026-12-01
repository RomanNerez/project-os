<?php

use App\Containers\AppSection\Release\UI\WEB\Controllers\CreateReleaseController;
use Illuminate\Support\Facades\Route;

Route::post('settings/releases', CreateReleaseController::class)
    ->name('settings.releases.store')
    ->middleware(['auth:web']);

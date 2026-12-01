<?php

use App\Containers\AppSection\Release\UI\WEB\Controllers\DeleteReleaseController;
use Illuminate\Support\Facades\Route;

Route::delete('settings/releases/{release}', DeleteReleaseController::class)
    ->name('settings.releases.destroy')
    ->middleware(['auth:web']);

<?php

use App\Containers\AppSection\Release\UI\WEB\Controllers\PublishReleaseController;
use Illuminate\Support\Facades\Route;

Route::post('settings/releases/{release}/publish', PublishReleaseController::class)
    ->name('settings.releases.publish')
    ->middleware(['auth:web']);

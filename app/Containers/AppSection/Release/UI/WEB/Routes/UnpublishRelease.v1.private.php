<?php

use App\Containers\AppSection\Release\UI\WEB\Controllers\UnpublishReleaseController;
use Illuminate\Support\Facades\Route;

Route::delete('settings/releases/{release}/publish', UnpublishReleaseController::class)
    ->name('settings.releases.unpublish')
    ->middleware(['auth:web']);

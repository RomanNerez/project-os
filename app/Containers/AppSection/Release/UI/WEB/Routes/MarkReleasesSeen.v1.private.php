<?php

use App\Containers\AppSection\Release\UI\WEB\Controllers\MarkReleasesSeenController;
use Illuminate\Support\Facades\Route;

Route::post('releases/seen', MarkReleasesSeenController::class)
    ->name('releases.seen')
    ->middleware(['auth:web']);

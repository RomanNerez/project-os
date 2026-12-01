<?php

use App\Containers\AppSection\Release\UI\WEB\Controllers\ListUnseenReleasesController;
use Illuminate\Support\Facades\Route;

Route::get('releases/unseen', ListUnseenReleasesController::class)
    ->name('releases.unseen')
    ->middleware(['auth:web']);

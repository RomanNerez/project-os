<?php

use App\Containers\AppSection\User\UI\WEB\Controllers\RequestEmailChangeController;
use Illuminate\Support\Facades\Route;

Route::put('profile/email', RequestEmailChangeController::class)
    ->name('profile.email.update')
    ->middleware(['auth:web', 'throttle:6,1']);

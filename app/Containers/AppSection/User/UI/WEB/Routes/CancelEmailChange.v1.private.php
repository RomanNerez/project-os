<?php

use App\Containers\AppSection\User\UI\WEB\Controllers\CancelEmailChangeController;
use Illuminate\Support\Facades\Route;

Route::delete('profile/email', CancelEmailChangeController::class)
    ->name('profile.email.cancel')
    ->middleware(['auth:web']);

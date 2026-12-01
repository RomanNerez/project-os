<?php

use App\Containers\AppSection\User\UI\WEB\Controllers\ConfirmEmailChangeController;
use Illuminate\Support\Facades\Route;

Route::get('profile/email/confirm/{hash}', ConfirmEmailChangeController::class)
    ->name('profile.email.confirm')
    ->middleware(['auth:web']);

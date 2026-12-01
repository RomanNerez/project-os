<?php

use App\Containers\AppSection\User\UI\WEB\Controllers\ResendEmailChangeController;
use Illuminate\Support\Facades\Route;

Route::post('profile/email/resend', ResendEmailChangeController::class)
    ->name('profile.email.resend')
    ->middleware(['auth:web', 'throttle:6,1']);

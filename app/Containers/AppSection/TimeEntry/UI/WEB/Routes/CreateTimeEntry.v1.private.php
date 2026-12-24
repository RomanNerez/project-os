<?php

use App\Containers\AppSection\TimeEntry\UI\WEB\Controllers\CreateTimeEntryController;
use Illuminate\Support\Facades\Route;

Route::post('projects/{project}/time-tracker/entries', CreateTimeEntryController::class)
    ->name('projects.time-tracker.store')
    ->middleware(['auth:web']);

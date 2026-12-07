<?php

use App\Containers\AppSection\Media\UI\WEB\Controllers\DownloadProjectTaskMediaController;
use Illuminate\Support\Facades\Route;

Route::get('projects/{project}/tasks/{task}/media/{media}/download', DownloadProjectTaskMediaController::class)
    ->middleware(['auth:web'])
    ->scopeBindings()
    ->name('projects.tasks.media.download');

<?php

namespace App\Containers\AppSection\Media\UI\WEB\Controllers;

use App\Containers\AppSection\Media\Models\Media;
use App\Containers\AppSection\Media\UI\WEB\Requests\DownloadProjectTaskMediaRequest;
use App\Containers\AppSection\Project\Models\Project;
use App\Containers\AppSection\Task\Models\Task;
use App\Ship\Parents\Controllers\WebController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class DownloadProjectTaskMediaController extends WebController
{
    /**
     * @param DownloadProjectTaskMediaRequest $request
     * @param Project $project
     * @param Task $task
     * @param Media $media
     * @return BinaryFileResponse
     */
    public function __invoke(DownloadProjectTaskMediaRequest $request, Project $project, Task $task, Media $media): BinaryFileResponse
    {
        return response()->download($media->getPath(), $media->file_name);
    }
}

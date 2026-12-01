<?php

namespace App\Containers\AppSection\Release\Actions;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tasks\UpdateReleaseTask;
use App\Containers\AppSection\Release\UI\WEB\Requests\UpdateReleaseRequest;
use App\Ship\Parents\Actions\Action as ParentAction;

final class UpdateReleaseAction extends ParentAction
{
    /**
     * @param UpdateReleaseTask $updateReleaseTask
     */
    public function __construct(
        private readonly UpdateReleaseTask $updateReleaseTask,
    ) {
    }

    /**
     * @param UpdateReleaseRequest $request
     * @param Release $release
     * @return Release
     */
    public function run(UpdateReleaseRequest $request, Release $release): Release
    {
        /** @var array{version: string, body: string} $data */
        $data = $request->validated();

        return $this->updateReleaseTask->run($release->id, $data);
    }
}

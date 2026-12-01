<?php

namespace App\Containers\AppSection\Release\Actions;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tasks\DeleteReleaseTask;
use App\Ship\Parents\Actions\Action as ParentAction;

final class DeleteReleaseAction extends ParentAction
{
    /**
     * @param DeleteReleaseTask $deleteReleaseTask
     */
    public function __construct(
        private readonly DeleteReleaseTask $deleteReleaseTask,
    ) {
    }

    /**
     * @param Release $release
     * @return bool
     */
    public function run(Release $release): bool
    {
        return $this->deleteReleaseTask->run($release->id);
    }
}

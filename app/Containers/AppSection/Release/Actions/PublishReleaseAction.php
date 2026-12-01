<?php

namespace App\Containers\AppSection\Release\Actions;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tasks\SetReleasePublishedAtTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Carbon\CarbonImmutable;

final class PublishReleaseAction extends ParentAction
{
    /**
     * @param SetReleasePublishedAtTask $setReleasePublishedAtTask
     */
    public function __construct(
        private readonly SetReleasePublishedAtTask $setReleasePublishedAtTask,
    ) {
    }

    /**
     * @param Release $release
     * @return Release
     */
    public function run(Release $release): Release
    {
        return $this->setReleasePublishedAtTask->run($release->id, CarbonImmutable::now());
    }
}

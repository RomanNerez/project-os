<?php

namespace App\Containers\AppSection\Release\Actions;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tasks\ListReleasesTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Database\Eloquent\Collection;

final class ListReleasesAction extends ParentAction
{
    /**
     * @param ListReleasesTask $listReleasesTask
     */
    public function __construct(
        private readonly ListReleasesTask $listReleasesTask,
    ) {
    }

    /**
     * @return Collection<int, Release>
     */
    public function run(): Collection
    {
        return $this->listReleasesTask->run();
    }
}

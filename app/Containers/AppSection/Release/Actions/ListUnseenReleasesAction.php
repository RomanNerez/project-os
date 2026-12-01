<?php

namespace App\Containers\AppSection\Release\Actions;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tasks\ListUnseenReleasesTask;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Database\Eloquent\Collection;

final class ListUnseenReleasesAction extends ParentAction
{
    /**
     * @param ListUnseenReleasesTask $listUnseenReleasesTask
     */
    public function __construct(
        private readonly ListUnseenReleasesTask $listUnseenReleasesTask,
    ) {
    }

    /**
     * @return Collection<int, Release>
     */
    public function run(User $user): Collection
    {
        return $this->listUnseenReleasesTask->run($user);
    }
}

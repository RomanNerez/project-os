<?php

namespace App\Containers\AppSection\Release\Tasks;

use App\Containers\AppSection\Release\Data\Repositories\ReleaseRepository;
use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class DeleteReleaseTask extends ParentTask
{
    /**
     * @param ReleaseRepository<Release> $repository
     */
    public function __construct(
        private readonly ReleaseRepository $repository,
    ) {
    }

    /**
     * @param int $id
     * @return bool
     */
    public function run(int $id): bool
    {
        return $this->repository->delete($id);
    }
}

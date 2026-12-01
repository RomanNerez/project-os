<?php

namespace App\Containers\AppSection\Release\Tasks;

use App\Containers\AppSection\Release\Data\Repositories\ReleaseRepository;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class HasUnseenReleasesTask extends ParentTask
{
    /**
     * @param ReleaseRepository<Release> $repository
     */
    public function __construct(
        private readonly ReleaseRepository $repository,
    ) {
    }

    /**
     * @param User $user
     * @return bool
     */
    public function run(User $user): bool
    {
        return $this->repository->scopeUnseenSince($user->releases_seen_at)->exists();
    }
}

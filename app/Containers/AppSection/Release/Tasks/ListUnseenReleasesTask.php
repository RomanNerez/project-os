<?php

namespace App\Containers\AppSection\Release\Tasks;

use App\Containers\AppSection\Release\Data\Repositories\ReleaseRepository;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Collection;

final class ListUnseenReleasesTask extends ParentTask
{
    /**
     * @param ReleaseRepository<Release> $repository
     */
    public function __construct(
        private readonly ReleaseRepository $repository,
    ) {
    }

    /**
     * @return Collection<int, Release>
     */
    public function run(User $user): Collection
    {
        return $this->repository
            ->scopeUnseenSince($user->releases_seen_at)
            ->orderBy('published_at', 'desc')
            ->orderBy('id', 'desc')
            ->all();
    }
}

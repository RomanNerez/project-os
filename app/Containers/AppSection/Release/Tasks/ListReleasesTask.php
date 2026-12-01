<?php

namespace App\Containers\AppSection\Release\Tasks;

use App\Containers\AppSection\Release\Data\Repositories\ReleaseRepository;
use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Collection;

final class ListReleasesTask extends ParentTask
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
    public function run(): Collection
    {
        return $this->repository
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->all();
    }
}

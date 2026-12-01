<?php

namespace App\Containers\AppSection\Release\Tasks;

use App\Containers\AppSection\Release\Data\Repositories\ReleaseRepository;
use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Carbon\CarbonInterface;

final class SetReleasePublishedAtTask extends ParentTask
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
     * @param CarbonInterface|null $publishedAt
     * @return Release
     */
    public function run(int $id, CarbonInterface|null $publishedAt): Release
    {
        return $this->repository->update(['published_at' => $publishedAt], $id);
    }
}

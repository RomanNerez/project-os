<?php

namespace App\Containers\AppSection\Release\Tasks;

use App\Containers\AppSection\Release\Data\Repositories\ReleaseRepository;
use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class CreateReleaseTask extends ParentTask
{
    /**
     * @param ReleaseRepository<Release> $repository
     */
    public function __construct(
        private readonly ReleaseRepository $repository,
    ) {
    }

    /**
     * @param array{version: string, body: string} $data
     */
    public function run(array $data): Release
    {
        return $this->repository->create([
            'version' => $data['version'],
            'body' => $data['body'],
            'published_at' => null,
        ]);
    }
}

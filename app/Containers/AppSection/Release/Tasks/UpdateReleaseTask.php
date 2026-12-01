<?php

namespace App\Containers\AppSection\Release\Tasks;

use App\Containers\AppSection\Release\Data\Repositories\ReleaseRepository;
use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class UpdateReleaseTask extends ParentTask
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
    public function run(int $id, array $data): Release
    {
        return $this->repository->update([
            'version' => $data['version'],
            'body' => $data['body'],
        ], $id);
    }
}

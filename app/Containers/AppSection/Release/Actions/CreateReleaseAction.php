<?php

namespace App\Containers\AppSection\Release\Actions;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tasks\CreateReleaseTask;
use App\Containers\AppSection\Release\UI\WEB\Requests\CreateReleaseRequest;
use App\Ship\Parents\Actions\Action as ParentAction;

final class CreateReleaseAction extends ParentAction
{
    /**
     * @param CreateReleaseTask $createReleaseTask
     */
    public function __construct(
        private readonly CreateReleaseTask $createReleaseTask,
    ) {
    }

    /**
     * @param CreateReleaseRequest $request
     * @return Release
     */
    public function run(CreateReleaseRequest $request): Release
    {
        /** @var array{version: string, body: string} $data */
        $data = $request->validated();

        return $this->createReleaseTask->run($data);
    }
}

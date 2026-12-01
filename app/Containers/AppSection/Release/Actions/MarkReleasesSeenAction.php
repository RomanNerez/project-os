<?php

namespace App\Containers\AppSection\Release\Actions;

use App\Containers\AppSection\Release\Tasks\MarkReleasesSeenTask;
use App\Containers\AppSection\Release\UI\WEB\Requests\MarkReleasesSeenRequest;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Actions\Action as ParentAction;
use Carbon\CarbonImmutable;

final class MarkReleasesSeenAction extends ParentAction
{
    /**
     * @param MarkReleasesSeenTask $markReleasesSeenTask
     */
    public function __construct(
        private readonly MarkReleasesSeenTask $markReleasesSeenTask,
    ) {
    }

    /**
     * @param MarkReleasesSeenRequest $request
     * @param User $user
     * @return User
     */
    public function run(MarkReleasesSeenRequest $request, User $user): User
    {
        return $this->markReleasesSeenTask->run($user, CarbonImmutable::parse($request->string('seen_until')->toString()));
    }
}

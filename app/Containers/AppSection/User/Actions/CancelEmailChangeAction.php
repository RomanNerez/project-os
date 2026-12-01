<?php

namespace App\Containers\AppSection\User\Actions;

use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\User\Tasks\UpdateUserTask;
use App\Ship\Parents\Actions\Action as ParentAction;

final class CancelEmailChangeAction extends ParentAction
{
    /**
     * @param UpdateUserTask $updateUserTask
     */
    public function __construct(
        private readonly UpdateUserTask $updateUserTask,
    ) {
    }

    /**
     * @param int $userId
     * @return User
     */
    public function run(int $userId): User
    {
        return $this->updateUserTask->run($userId, ['pending_email' => null]);
    }
}

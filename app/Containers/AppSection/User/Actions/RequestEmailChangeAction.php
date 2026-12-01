<?php

namespace App\Containers\AppSection\User\Actions;

use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\User\Notifications\ConfirmEmailChangeNotification;
use App\Containers\AppSection\User\Tasks\UpdateUserTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Support\Facades\Notification;

final class RequestEmailChangeAction extends ParentAction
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
     * @param string $email
     * @return User
     */
    public function run(int $userId, string $email): User
    {
        $user = $this->updateUserTask->run($userId, ['pending_email' => strtolower($email)]);

        $pendingEmail = (string) $user->pending_email;

        Notification::route('mail', $pendingEmail)->notify(new ConfirmEmailChangeNotification($pendingEmail));

        return $user;
    }
}

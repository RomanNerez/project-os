<?php

namespace App\Containers\AppSection\User\Actions;

use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\User\Notifications\EmailChangedNotification;
use App\Containers\AppSection\User\Tasks\DeleteOtherUserSessionsTask;
use App\Containers\AppSection\User\Tasks\DeletePasswordResetTokensTask;
use App\Containers\AppSection\User\Tasks\IsEmailTakenTask;
use App\Containers\AppSection\User\Tasks\UpdateUserTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

final class ConfirmEmailChangeAction extends ParentAction
{
    /**
     * @param IsEmailTakenTask $isEmailTakenTask
     * @param UpdateUserTask $updateUserTask
     * @param DeleteOtherUserSessionsTask $deleteOtherUserSessionsTask
     * @param DeletePasswordResetTokensTask $deletePasswordResetTokensTask
     */
    public function __construct(
        private readonly IsEmailTakenTask $isEmailTakenTask,
        private readonly UpdateUserTask $updateUserTask,
        private readonly DeleteOtherUserSessionsTask $deleteOtherUserSessionsTask,
        private readonly DeletePasswordResetTokensTask $deletePasswordResetTokensTask,
    ) {
    }

    /**
     * @param int $userId
     * @param string $currentSessionId
     * @return bool
     */
    public function run(int $userId, string $currentSessionId): bool
    {
        try {
            $emails = DB::transaction(function () use ($userId, $currentSessionId): array|null {
                $user = User::query()->lockForUpdate()->findOrFail($userId);
                $newEmail = (string) $user->pending_email;

                if ($this->isEmailTakenTask->run($newEmail, $user->id)) {
                    $this->updateUserTask->run($user->id, ['pending_email' => null]);

                    return null;
                }

                $oldEmail = (string) $user->email;

                $user->forceFill([
                    'email' => $newEmail,
                    'email_verified_at' => Date::now(),
                    'pending_email' => null,
                    'remember_token' => Str::random(60),
                ])->save();

                $this->deletePasswordResetTokensTask->run($oldEmail);
                $this->deleteOtherUserSessionsTask->run($user->id, $currentSessionId);

                return ['old' => $oldEmail, 'new' => $newEmail];
            });
        } catch (UniqueConstraintViolationException) {
            $this->updateUserTask->run($userId, ['pending_email' => null]);

            return false;
        }

        if (null === $emails) {
            return false;
        }

        Notification::route('mail', $emails['old'])->notify(new EmailChangedNotification($emails['new']));

        return true;
    }
}

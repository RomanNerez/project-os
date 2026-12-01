<?php

namespace App\Containers\AppSection\User\Tasks;

use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class IsEmailTakenTask extends ParentTask
{
    /**
     * @param string $email
     * @param int $exceptUserId
     * @return bool
     */
    public function run(string $email, int $exceptUserId): bool
    {
        return User::query()
            ->whereRaw('lower(email) = lower(?)', [$email])
            ->whereKeyNot($exceptUserId)
            ->exists();
    }
}

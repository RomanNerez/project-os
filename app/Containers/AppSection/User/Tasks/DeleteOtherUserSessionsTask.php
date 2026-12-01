<?php

namespace App\Containers\AppSection\User\Tasks;

use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;

final class DeleteOtherUserSessionsTask extends ParentTask
{
    /**
     * @param int $userId
     * @param string $currentSessionId
     * @return int
     */
    public function run(int $userId, string $currentSessionId): int
    {
        return DB::table(config()->string('session.table'))
            ->where('user_id', $userId)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }
}

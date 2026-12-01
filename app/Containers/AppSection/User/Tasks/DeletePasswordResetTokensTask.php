<?php

namespace App\Containers\AppSection\User\Tasks;

use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;

final class DeletePasswordResetTokensTask extends ParentTask
{
    /**
     * @param string $email
     * @return int
     */
    public function run(string $email): int
    {
        $broker = config()->string('auth.defaults.passwords');

        return DB::table(config()->string("auth.passwords.{$broker}.table"))
            ->whereRaw('lower(email) = lower(?)', [$email])
            ->delete();
    }
}

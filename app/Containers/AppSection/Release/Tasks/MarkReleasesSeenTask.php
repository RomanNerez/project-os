<?php

namespace App\Containers\AppSection\Release\Tasks;

use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class MarkReleasesSeenTask extends ParentTask
{
    /**
     * Moves the seen mark up to the newest shown release, never past now and never back.
     */
    public function run(User $user, CarbonInterface $seenUntil): User
    {
        $now = CarbonImmutable::now();
        $mark = CarbonImmutable::instance($seenUntil)->setTimezone($now->getTimezone());

        if ($mark->greaterThan($now)) {
            $mark = $now;
        }

        if (null !== $user->releases_seen_at && $user->releases_seen_at->greaterThanOrEqualTo($mark)) {
            return $user;
        }

        $user->forceFill(['releases_seen_at' => $mark])->save();

        return $user;
    }
}

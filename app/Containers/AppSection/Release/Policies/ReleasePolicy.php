<?php

namespace App\Containers\AppSection\Release\Policies;

use App\Containers\AppSection\Authorization\Enums\Permission;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Policies\Policy as ParentPolicy;

final class ReleasePolicy extends ParentPolicy
{
    /**
     * @param User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    /**
     * @param User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    /**
     * @param User $user
     * @return bool
     */
    public function update(User $user): bool
    {
        return $this->canManage($user);
    }

    /**
     * @param User $user
     * @return bool
     */
    public function delete(User $user): bool
    {
        return $this->canManage($user);
    }

    /**
     * @param User $user
     * @return bool
     */
    public function publish(User $user): bool
    {
        return $this->canManage($user);
    }

    /**
     * @param User $user
     * @return bool
     */
    private function canManage(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->checkPermissionTo(Permission::RELEASES_MANAGE->value, Permission::GUARD);
    }
}

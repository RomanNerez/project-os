<?php

namespace App\Containers\AppSection\Release\Providers;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tasks\HasUnseenReleasesTask;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Middleware\HandleInertiaRequests;
use App\Ship\Parents\Providers\ServiceProvider as ParentServiceProvider;

final class ReleaseServiceProvider extends ParentServiceProvider
{
    /**
     * @return void
     */
    public function boot(): void
    {
        $this->app->afterResolving(HandleInertiaRequests::class, static function (HandleInertiaRequests $middleware): void {
            $middleware->shareUserProp(
                'has_unseen_releases',
                static fn (User $user): bool => app(HasUnseenReleasesTask::class)->run($user),
            );
            $middleware->shareUserProp(
                'permissions.manage_releases',
                static fn (User $user): bool => $user->can('viewAny', Release::class),
            );
        });
    }

    /**
     * @return void
     */
    public function register(): void
    {
    }
}

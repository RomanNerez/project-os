<?php

namespace App\Ship\Middleware;

use App\Containers\AppSection\Authorization\Models\Role;
use App\Containers\AppSection\Project\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @var array<string, \Closure> */
    private array $userProps = [];

    /**
     * @param string $key
     * @param \Closure $resolver
     * @return void
     */
    public function shareUserProp(string $key, \Closure $resolver): void
    {
        $this->userProps[$key] = $resolver;
    }

    public function share(Request $request): array
    {
        $user = $request->user('web');

        return [
            ...parent::share($request),
            'auth' => [
                'user' => null !== $user ? $this->withUserProps([
                    ...$user->only(['id', 'name', 'email']),
                    'avatar_url' => $user->getAvatarUrl(),
                    'unread_notifications_count' => $user->unreadNotifications()->count(),
                    'permissions' => [
                        'manage_users' => $user->can('index', [$user::class]),
                        'create_users' => $user->can('create', [$user::class]),
                        'create_projects' => $user->can('create', Project::class),
                        'manage_roles' => $user->can('create', Role::class),
                    ],
                ], $user) : null,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $props
     * @param mixed $user
     * @return array<mixed>
     */
    private function withUserProps(array $props, mixed $user): array
    {
        foreach ($this->userProps as $key => $resolver) {
            Arr::set($props, $key, $resolver($user));
        }

        return $props;
    }
}

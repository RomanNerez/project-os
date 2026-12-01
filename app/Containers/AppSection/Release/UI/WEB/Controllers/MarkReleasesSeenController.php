<?php

namespace App\Containers\AppSection\Release\UI\WEB\Controllers;

use App\Containers\AppSection\Release\Actions\MarkReleasesSeenAction;
use App\Containers\AppSection\Release\UI\WEB\Requests\MarkReleasesSeenRequest;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\JsonResponse;

final class MarkReleasesSeenController extends WebController
{
    /**
     * @param MarkReleasesSeenAction $action
     */
    public function __construct(
        private readonly MarkReleasesSeenAction $action,
    ) {
    }

    /**
     * @param MarkReleasesSeenRequest $request
     * @return JsonResponse
     */
    public function __invoke(MarkReleasesSeenRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('web');
        $user = $this->action->run($request, $user);

        return response()->json(['releases_seen_at' => $user->releases_seen_at?->toIso8601String()]);
    }
}

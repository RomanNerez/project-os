<?php

namespace App\Containers\AppSection\Release\UI\WEB\Controllers;

use App\Containers\AppSection\Release\Actions\ListUnseenReleasesAction;
use App\Containers\AppSection\Release\UI\API\Transformers\ReleaseTransformer;
use App\Containers\AppSection\Release\UI\WEB\Requests\ListUnseenReleasesRequest;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\JsonResponse;

final class ListUnseenReleasesController extends WebController
{
    /**
     * @param ListUnseenReleasesAction $action
     */
    public function __construct(
        private readonly ListUnseenReleasesAction $action,
    ) {
    }

    /**
     * @param ListUnseenReleasesRequest $request
     * @return JsonResponse
     */
    public function __invoke(ListUnseenReleasesRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('web');

        return response()->json(fractal($this->action->run($user), new ReleaseTransformer())->toArray());
    }
}

<?php

namespace App\Containers\AppSection\Release\UI\WEB\Controllers;

use App\Containers\AppSection\Release\Actions\ListReleasesAction;
use App\Containers\AppSection\Release\UI\API\Transformers\ReleaseTransformer;
use App\Containers\AppSection\Release\UI\WEB\Requests\ListReleasesRequest;
use App\Ship\Parents\Controllers\WebController;
use Inertia\Inertia;
use Inertia\Response;

final class ListReleasesController extends WebController
{
    /**
     * @param ListReleasesAction $action
     */
    public function __construct(
        private readonly ListReleasesAction $action,
    ) {
    }

    /**
     * @param ListReleasesRequest $request
     * @return Response
     */
    public function __invoke(ListReleasesRequest $request): Response
    {
        return Inertia::render('settings', [
            'tab' => 'releases',
            'releases' => fractal($this->action->run(), new ReleaseTransformer())->toArray(),
        ]);
    }
}

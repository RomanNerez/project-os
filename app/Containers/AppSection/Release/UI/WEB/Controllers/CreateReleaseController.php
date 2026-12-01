<?php

namespace App\Containers\AppSection\Release\UI\WEB\Controllers;

use App\Containers\AppSection\Release\Actions\CreateReleaseAction;
use App\Containers\AppSection\Release\UI\WEB\Requests\CreateReleaseRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;

final class CreateReleaseController extends WebController
{
    /**
     * @param CreateReleaseAction $action
     */
    public function __construct(
        private readonly CreateReleaseAction $action,
    ) {
    }

    /**
     * @param CreateReleaseRequest $request
     * @return RedirectResponse
     */
    public function __invoke(CreateReleaseRequest $request): RedirectResponse
    {
        $this->action->run($request);

        return back();
    }
}

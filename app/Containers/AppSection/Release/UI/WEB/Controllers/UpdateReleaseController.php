<?php

namespace App\Containers\AppSection\Release\UI\WEB\Controllers;

use App\Containers\AppSection\Release\Actions\UpdateReleaseAction;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\UI\WEB\Requests\UpdateReleaseRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;

final class UpdateReleaseController extends WebController
{
    /**
     * @param UpdateReleaseAction $action
     */
    public function __construct(
        private readonly UpdateReleaseAction $action,
    ) {
    }

    /**
     * @param UpdateReleaseRequest $request
     * @param Release $release
     * @return RedirectResponse
     */
    public function __invoke(UpdateReleaseRequest $request, Release $release): RedirectResponse
    {
        $this->action->run($request, $release);

        return back();
    }
}

<?php

namespace App\Containers\AppSection\Release\UI\WEB\Controllers;

use App\Containers\AppSection\Release\Actions\DeleteReleaseAction;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\UI\WEB\Requests\DeleteReleaseRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;

final class DeleteReleaseController extends WebController
{
    /**
     * @param DeleteReleaseAction $action
     */
    public function __construct(
        private readonly DeleteReleaseAction $action,
    ) {
    }

    /**
     * @param DeleteReleaseRequest $request
     * @param Release $release
     * @return RedirectResponse
     */
    public function __invoke(DeleteReleaseRequest $request, Release $release): RedirectResponse
    {
        $this->action->run($release);

        return back();
    }
}

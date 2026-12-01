<?php

namespace App\Containers\AppSection\Release\UI\WEB\Controllers;

use App\Containers\AppSection\Release\Actions\UnpublishReleaseAction;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\UI\WEB\Requests\UnpublishReleaseRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;

final class UnpublishReleaseController extends WebController
{
    /**
     * @param UnpublishReleaseAction $action
     */
    public function __construct(
        private readonly UnpublishReleaseAction $action,
    ) {
    }

    /**
     * @param UnpublishReleaseRequest $request
     * @param Release $release
     * @return RedirectResponse
     */
    public function __invoke(UnpublishReleaseRequest $request, Release $release): RedirectResponse
    {
        $this->action->run($release);

        return back();
    }
}

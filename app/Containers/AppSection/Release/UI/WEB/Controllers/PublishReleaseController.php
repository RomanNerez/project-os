<?php

namespace App\Containers\AppSection\Release\UI\WEB\Controllers;

use App\Containers\AppSection\Release\Actions\PublishReleaseAction;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\UI\WEB\Requests\PublishReleaseRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;

final class PublishReleaseController extends WebController
{
    /**
     * @param PublishReleaseAction $action
     */
    public function __construct(
        private readonly PublishReleaseAction $action,
    ) {
    }

    /**
     * @param PublishReleaseRequest $request
     * @param Release $release
     * @return RedirectResponse
     */
    public function __invoke(PublishReleaseRequest $request, Release $release): RedirectResponse
    {
        $this->action->run($release);

        return back();
    }
}

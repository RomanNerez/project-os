<?php

namespace App\Containers\AppSection\User\UI\WEB\Controllers;

use App\Containers\AppSection\User\Actions\ResendEmailChangeAction;
use App\Containers\AppSection\User\UI\WEB\Requests\ResendEmailChangeRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class ResendEmailChangeController extends WebController
{
    /**
     * @param ResendEmailChangeAction $action
     */
    public function __construct(
        private readonly ResendEmailChangeAction $action,
    ) {
    }

    /**
     * @param ResendEmailChangeRequest $request
     * @return RedirectResponse
     */
    public function __invoke(ResendEmailChangeRequest $request): RedirectResponse
    {
        $this->action->run($request->user('web'));

        Inertia::flash('status', 'Лист підтвердження надіслано повторно.');

        return back();
    }
}

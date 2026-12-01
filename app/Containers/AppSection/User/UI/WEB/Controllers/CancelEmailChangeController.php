<?php

namespace App\Containers\AppSection\User\UI\WEB\Controllers;

use App\Containers\AppSection\User\Actions\CancelEmailChangeAction;
use App\Containers\AppSection\User\UI\WEB\Requests\CancelEmailChangeRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;

final class CancelEmailChangeController extends WebController
{
    /**
     * @param CancelEmailChangeAction $action
     */
    public function __construct(
        private readonly CancelEmailChangeAction $action,
    ) {
    }

    /**
     * @param CancelEmailChangeRequest $request
     * @return RedirectResponse
     */
    public function __invoke(CancelEmailChangeRequest $request): RedirectResponse
    {
        $this->action->run($request->user('web')->id);

        return back();
    }
}

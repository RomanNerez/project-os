<?php

namespace App\Containers\AppSection\User\UI\WEB\Controllers;

use App\Containers\AppSection\User\Actions\RequestEmailChangeAction;
use App\Containers\AppSection\User\UI\WEB\Requests\RequestEmailChangeRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;

final class RequestEmailChangeController extends WebController
{
    /**
     * @param RequestEmailChangeAction $action
     */
    public function __construct(
        private readonly RequestEmailChangeAction $action,
    ) {
    }

    /**
     * @param RequestEmailChangeRequest $request
     * @return RedirectResponse
     */
    public function __invoke(RequestEmailChangeRequest $request): RedirectResponse
    {
        $this->action->run($request->user('web')->id, $request->string('email')->toString());

        return back();
    }
}

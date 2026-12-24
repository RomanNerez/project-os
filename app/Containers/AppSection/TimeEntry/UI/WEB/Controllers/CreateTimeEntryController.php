<?php

namespace App\Containers\AppSection\TimeEntry\UI\WEB\Controllers;

use App\Containers\AppSection\Project\Models\Project;
use App\Containers\AppSection\TimeEntry\Actions\CreateTimeEntryAction;
use App\Containers\AppSection\TimeEntry\UI\WEB\Requests\CreateTimeEntryRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;

final class CreateTimeEntryController extends WebController
{
    public function __construct(
        private readonly CreateTimeEntryAction $action,
    ) {
    }

    public function __invoke(CreateTimeEntryRequest $request, Project $project): RedirectResponse
    {
        $this->action->run($request, $request->user('web')->id, $project->id);

        return back();
    }
}

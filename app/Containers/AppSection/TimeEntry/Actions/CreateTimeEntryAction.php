<?php

namespace App\Containers\AppSection\TimeEntry\Actions;

use App\Containers\AppSection\Task\Tasks\FindVisibleTaskTask;
use App\Containers\AppSection\TimeEntry\Models\TimeEntry;
use App\Containers\AppSection\TimeEntry\Tasks\CreateTimeEntryTask;
use App\Containers\AppSection\TimeEntry\UI\WEB\Requests\CreateTimeEntryRequest;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class CreateTimeEntryAction extends ParentAction
{
    public function __construct(
        private readonly CreateTimeEntryTask $createTimeEntryTask,
        private readonly FindVisibleTaskTask $findVisibleTaskTask,
    ) {
    }

    /**
     * @throws ValidationException
     */
    public function run(CreateTimeEntryRequest $request, int $userId, int $projectId): TimeEntry
    {
        $taskId = $request->integer('task_id');
        $description = $request->filled('description') ? $request->string('description')->toString() : null;
        $task = null;

        if ($taskId > 0) {
            $task = $this->findVisibleTaskTask->run($taskId, $userId);

            if (null === $task || (int) $task->project_id !== $projectId) {
                throw ValidationException::withMessages(['task_id' => 'Задачу не знайдено.']);
            }
        }

        return $this->createTimeEntryTask->run([
            'user_id' => $userId,
            'project_id' => $projectId,
            'task_id' => $task?->id,
            'description' => $description ?? $task?->title,
            'started_at' => Carbon::parse($request->string('started_at')->toString())->startOfSecond(),
            'stopped_at' => Carbon::parse($request->string('stopped_at')->toString())->startOfSecond(),
        ]);
    }
}

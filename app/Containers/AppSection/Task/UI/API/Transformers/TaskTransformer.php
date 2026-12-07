<?php

namespace App\Containers\AppSection\Task\UI\API\Transformers;

use App\Containers\AppSection\Comment\UI\API\Transformers\CommentTransformer;
use App\Containers\AppSection\Finance\UI\API\Transformers\FinanceTaskTransformer;
use App\Containers\AppSection\Media\UI\API\Transformers\MediaTransformer;
use App\Containers\AppSection\Project\UI\API\Transformers\ProjectTransformer;
use App\Containers\AppSection\Task\Models\Task;
use App\Containers\AppSection\TimeEntry\UI\API\Transformers\TimeEntryTransformer;
use App\Containers\AppSection\User\UI\API\Transformers\UserTransformer;
use App\Ship\Parents\Transformers\Transformer as ParentTransformer;

final class TaskTransformer extends ParentTransformer
{
    /**
     * @var array<int, string>
     */
    protected array $defaultIncludes = [];

    /**
     * @var array<int, string>
     */
    protected array $availableIncludes = [
        'project',
        'assignee',
        'comments',
        'media',
        'time_entries',
        'finances',
        'activities',
    ];

    /**
     * @param Task $item
     * @return array
     */
    public function transform(Task $item): array
    {
        $user = auth()->user();

        return [
            'id' => $item->id,
            'title' => $item->title,
            'description' => $item->description,
            'status' => $item->status,
            'priority' => $item->priority,
            'estimate' => $item->estimate,
            'project_id' => $item->project_id,
            'assignee_id' => $item->assignee_id,
            'permissions' => [
                'comment' => $user?->can('comment', $item) ?? false,
                'upload_files' => $user?->can('uploadFiles', $item) ?? false,
                'view_files' => $user?->can('viewFiles', $item) ?? false,
                'delete_files' => $user?->can('deleteFiles', $item) ?? false,
            ],
        ];
    }

    /**
     * @param Task $task
     * @return array
     */
    public function includeProject(Task $task)
    {
        return $this->nullableItem($task->project, new ProjectTransformer());
    }

    /**
     * @param Task $task
     * @return array
     */
    public function includeAssignee(Task $task)
    {
        return $this->nullableItem($task->assignee, new UserTransformer());
    }

    /**
     * @param Task $task
     * @return array
     */
    public function includeMedia(Task $task)
    {
        return $this->collection($task->getMedia(), new MediaTransformer());
    }

    /**
     * @param Task $task
     * @return array
     */
    public function includeComments(Task $task)
    {
        // The comment policy checks the commented task; reuse it instead of lazy-loading per comment.
        $task->comments->each->setRelation('model', $task);

        return $this->collection($task->comments, new CommentTransformer());
    }

    /**
     * @param Task $task
     * @return array
     */
    public function includeTimeEntries(Task $task)
    {
        // The entry transformer reads the task and its project; reuse the loaded ones instead of querying per entry.
        $task->timeEntries->each(static function ($entry) use ($task): void {
            $entry->setRelation('task', $task);
            $entry->setRelation('project', $task->project);
        });

        return $this->collection($task->timeEntries, new TimeEntryTransformer());
    }

    /**
     * @param Task $task
     * @return array
     */
    public function includeActivities(Task $task)
    {
        return $this->collection($task->activitiesAsSubject, new TaskActivityTransformer());
    }

    /**
     * @param Task $task
     * @return array
     */
    public function includeFinances(Task $task)
    {
        return $this->collection($task->finances, new FinanceTaskTransformer());
    }
}

<?php

namespace App\Containers\AppSection\Project\UI\API\Transformers;

use App\Containers\AppSection\Project\Models\Project;
use App\Containers\AppSection\Project\Models\ProjectUser;
use App\Containers\AppSection\Task\Enums\TaskStatus;
use App\Containers\AppSection\User\UI\API\Transformers\UserTransformer;
use App\Ship\Parents\Transformers\Transformer as ParentTransformer;

final class ProjectTransformer extends ParentTransformer
{
    /**
     * @var array<int, string>
     */
    protected array $availableIncludes = [
        'user',
        'members',
        'task_status_counts',
    ];

    /**
     * @param Project $item
     * @return array
     */
    public function transform(Project $item): array
    {
        // NEED TO FIX
        $user = auth()->user();

        return [
            'id' => $item->id,
            'user_id' => $item->user_id,
            'title' => $item->title,
            'description' => $item->description,
            'status' => $item->status,
            'budget' => $item->budget,
            'active_until' => $item->active_until?->toDateString(),
            'permissions' => [
                'update' => $user?->can('update', $item) ?? false,
                'delete' => $user?->can('delete', $item) ?? false,
                'manage_members' => $user?->can('addMember', [ProjectUser::class, $item]) ?? false,
                'create_task' => $user?->can('createTask', $item) ?? false,
                'update_task' => $user?->can('updateTask', $item) ?? false,
                'delete_task' => $user?->can('deleteTask', $item) ?? false,
                'manage_finances' => $user?->can('manageFinances', $item) ?? false,
            ],
        ];
    }

    /**
     * @param Project $item
     * @return array
     */
    public function includeUser(Project $item)
    {
        return $this->item($item->user, new UserTransformer());
    }

    /**
     * @param Project $item
     * @return array
     */
    public function includeMembers(Project $item)
    {
        $canManageMembers = auth()->user()?->can('addMember', [ProjectUser::class, $item]) ?? false;

        return $this->collection($item->members, new ProjectMemberTransformer($canManageMembers));
    }

    /**
     * @param Project $item
     * @return array
     */
    public function includeTaskStatusCounts(Project $item)
    {
        return $this->primitive([
            'total' => $item->tasks_count ?? 0,
            TaskStatus::DONE->value => $item->done_tasks_count ?? 0,
        ]);
    }
}

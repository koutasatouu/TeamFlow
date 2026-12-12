<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    public function __construct(private ProjectPolicy $projects) {}

    public function view(User $user, Task $task): Response
    {
        return $this->projects->view($user, $task->project);
    }

    public function update(User $user, Task $task): Response
    {
        return $this->projects->contribute($user, $task->project);
    }

    /** The owner, or the member who created the task. */
    public function delete(User $user, Task $task): Response
    {
        $role = $task->project->roleOf($user);

        if (! $role) {
            return Response::denyAsNotFound();
        }

        return $role === 'owner' || ($role === 'member' && $task->created_by === $user->id)
            ? Response::allow()
            : Response::deny('Only the project owner or the task creator can delete this task.');
    }
}

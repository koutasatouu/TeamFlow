<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Roles: owner has full control, member works on tasks, viewer only reads.
 * People outside the project get 404, so they cannot tell it exists.
 */
class ProjectPolicy
{
    public function view(User $user, Project $project): Response
    {
        return $project->roleOf($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Change the project itself, its members and its board columns. */
    public function manage(User $user, Project $project): Response
    {
        return $this->allowRoles($user, $project, ['owner'], 'Only the project owner can do this.');
    }

    /** Create and edit tasks and comments. */
    public function contribute(User $user, Project $project): Response
    {
        return $this->allowRoles($user, $project, ['owner', 'member'], 'Viewers can only read this project.');
    }

    public function delete(User $user, Project $project): Response
    {
        return $this->manage($user, $project);
    }

    private function allowRoles(User $user, Project $project, array $roles, string $message): Response
    {
        $role = $project->roleOf($user);

        if (! $role) {
            return Response::denyAsNotFound();
        }

        return in_array($role, $roles, true) ? Response::allow() : Response::deny($message);
    }
}

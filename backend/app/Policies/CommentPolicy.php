<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    /** Only the author edits a comment, while they can still contribute. */
    public function update(User $user, Comment $comment): Response
    {
        $role = $comment->task->project->roleOf($user);

        if (! $role) {
            return Response::denyAsNotFound();
        }

        return $comment->user_id === $user->id && $role !== 'viewer'
            ? Response::allow()
            : Response::deny('Only the author can edit this comment.');
    }

    /** The author, or the project owner for moderation. */
    public function delete(User $user, Comment $comment): Response
    {
        $role = $comment->task->project->roleOf($user);

        if (! $role) {
            return Response::denyAsNotFound();
        }

        return $role === 'owner' || ($comment->user_id === $user->id && $role !== 'viewer')
            ? Response::allow()
            : Response::deny('Only the author or the project owner can delete this comment.');
    }
}

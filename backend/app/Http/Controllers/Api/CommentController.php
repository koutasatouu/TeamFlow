<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Task;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function __construct(private ActivityLogger $activity) {}

    /** Oldest first, 50 a page. Replies point to their parent with parent_id. */
    public function index(Task $task): AnonymousResourceCollection
    {
        Gate::authorize('view', $task);

        return CommentResource::collection(
            $task->comments()->with('user')->oldest()->oldest('id')->paginate(50)
        );
    }

    public function store(CommentRequest $request, Task $task): JsonResponse
    {
        $comment = $task->comments()->create($request->validated() + ['user_id' => $request->user()->id]);

        $this->activity->log($task->project, 'comment.created', $comment,
            "{$this->activity->actorName()} commented on \"{$task->title}\".", ['task_id' => $task->id]);

        return (new CommentResource($comment->load('user')))->response()->setStatusCode(201);
    }

    public function update(CommentRequest $request, Comment $comment): CommentResource
    {
        $comment->update($request->validated() + ['edited_at' => now()]);

        $this->activity->log($comment->task->project, 'comment.updated', $comment,
            "{$this->activity->actorName()} edited a comment on \"{$comment->task->title}\".", ['task_id' => $comment->task_id]);

        return new CommentResource($comment->load('user'));
    }

    public function destroy(Comment $comment): JsonResponse
    {
        Gate::authorize('delete', $comment);

        $this->activity->log($comment->task->project, 'comment.deleted', $comment,
            "{$this->activity->actorName()} deleted a comment on \"{$comment->task->title}\".", ['task_id' => $comment->task_id]);
        $comment->delete();

        return response()->json(['message' => 'Comment deleted.']);
    }
}

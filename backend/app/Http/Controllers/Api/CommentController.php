<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\CommentRequest;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request, Project $project, int $task): JsonResponse
    {
        $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $t = $this->task($project, $task);

        $comments = Comment::where('task_id', $t->id)
            ->with('author:id,name')
            ->orderBy('created_at')->orderBy('id')
            ->paginate((int) $request->query('per_page', 50));

        return response()->json($comments);
    }

    public function store(CommentRequest $request, Project $project, int $task): JsonResponse
    {
        $t = $this->task($project, $task);

        $parentId = $request->validated('parent_id');
        if ($parentId !== null && ! Comment::where('task_id', $t->id)->whereKey($parentId)->exists()) {
            return response()->json([
                'message' => 'Data tidak valid.',
                'errors' => ['parent_id' => ['Komentar induk tidak ditemukan di task ini.']],
            ], 422);
        }

        $comment = new Comment(['body' => $request->validated('body'), 'parent_id' => $parentId]);
        $comment->task_id = $t->id;
        $comment->user_id = $request->user()->id;
        $comment->save();

        $this->logger->log($request, $project, 'comment', $comment->id, 'created', "Komentar pada task \"{$t->title}\"");

        return response()->json(['data' => $comment->load('author:id,name')], 201);
    }

    public function update(CommentRequest $request, Project $project, int $comment): JsonResponse
    {
        $c = $this->comment($project, $comment);
        if ($c->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Hanya penulis yang boleh mengubah komentar.'], 403);
        }

        $c->forceFill(['body' => $request->validated('body'), 'edited_at' => now()])->save();
        $this->logger->log($request, $project, 'comment', $c->id, 'updated', 'Komentar diubah');

        return response()->json(['data' => $c]);
    }

    public function destroy(Request $request, Project $project, int $comment): JsonResponse
    {
        $c = $this->comment($project, $comment);
        $isOwner = $request->attributes->get('project_role') === 'owner';
        if ($c->user_id !== $request->user()->id && ! $isOwner) {
            return response()->json(['message' => 'Hanya penulis atau owner yang boleh menghapus komentar.'], 403);
        }

        $c->delete();
        $this->logger->log($request, $project, 'comment', $c->id, 'deleted', 'Komentar dihapus');

        return response()->json(null, 204);
    }

    private function task(Project $project, int $id): Task
    {
        return Task::where('project_id', $project->id)->findOrFail($id);
    }

    private function comment(Project $project, int $id): Comment
    {
        return Comment::whereIn('task_id', Task::withTrashed()->where('project_id', $project->id)->select('id'))->findOrFail($id);
    }
}

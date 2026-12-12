<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    /** Filters: ?column_id=, ?assignee_id=, ?priority=, ?search= */
    public function index(Request $request, Project $project): AnonymousResourceCollection
    {
        Gate::authorize('view', $project);

        $filters = $request->validate([
            'column_id' => ['sometimes', 'integer'],
            'assignee_id' => ['sometimes', 'integer'],
            'priority' => ['sometimes', 'in:'.implode(',', Task::PRIORITIES)],
            'search' => ['sometimes', 'string', 'max:100'],
        ]);

        $tasks = $project->tasks()
            ->with(['assignees', 'creator'])
            ->withCount('comments')
            ->when($filters['column_id'] ?? null, fn ($q, $id) => $q->where('column_id', $id))
            ->when($filters['priority'] ?? null, fn ($q, $p) => $q->where('priority', $p))
            ->when($filters['assignee_id'] ?? null, fn ($q, $id) => $q->whereHas('assignees', fn ($a) => $a->where('users.id', $id)))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->whereLike('title', '%'.$s.'%', caseSensitive: false))
            ->orderBy('column_id')
            ->orderBy('position')
            ->get();

        return TaskResource::collection($tasks);
    }

    public function store(TaskRequest $request, Project $project): JsonResponse
    {
        $data = $request->validated();
        $columnId = $data['column_id'] ?? $project->columns()->value('id');

        $task = DB::transaction(function () use ($request, $project, $data, $columnId) {
            $task = $project->tasks()->create(collect($data)->except('assignee_ids')->all() + [
                'column_id' => $columnId,
                'created_by' => $request->user()->id,
                'position' => (int) $project->tasks()->where('column_id', $columnId)->max('position') + 1,
            ]);

            $this->syncAssignees($task, $data['assignee_ids'] ?? [], $request->user()->id);

            return $task;
        });

        return $this->show($task)->response()->setStatusCode(201);
    }

    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        return new TaskResource($task->load(['assignees', 'creator'])->loadCount('comments'));
    }

    public function update(TaskRequest $request, Task $task): TaskResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $task, $data) {
            $task->update(collect($data)->except('assignee_ids')->all());

            if (array_key_exists('assignee_ids', $data)) {
                $this->syncAssignees($task, $data['assignee_ids'], $request->user()->id);
            }
        });

        return $this->show($task);
    }

    /** Soft delete. */
    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->json(['message' => 'Task deleted.']);
    }

    private function syncAssignees(Task $task, array $userIds, int $assignedBy): void
    {
        $task->assignees()->sync(
            collect($userIds)->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $assignedBy]])->all()
        );
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\MoveTaskRequest;
use App\Http\Requests\Task\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Services\ActivityLogger;
use App\Services\TaskWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function __construct(private ActivityLogger $activity, private TaskWorkflow $workflow) {}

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
            $task = $project->tasks()->make(collect($data)->except('assignee_ids')->all() + [
                'column_id' => $columnId,
                'created_by' => $request->user()->id,
                'position' => (int) $project->tasks()->where('column_id', $columnId)->max('position') + 1,
            ]);
            $this->workflow->applyColumnState($task, $request->user());
            $task->save();

            $this->syncAssignees($task, $data['assignee_ids'] ?? [], $request->user()->id);

            $this->activity->log($project, 'task.created', $task,
                "{$this->activity->actorName()} created the task \"{$task->title}\".",
                ['column' => $task->column->only('id', 'name'), 'assignee_ids' => $data['assignee_ids'] ?? []]);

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
            $before = $task->getAttributes();
            $task->update(collect($data)->except('assignee_ids')->all());
            $changes = $this->activity->changes($task, $before);

            if (array_key_exists('assignee_ids', $data)) {
                $result = $this->syncAssignees($task, $data['assignee_ids'], $request->user()->id);

                if ($result['attached'] || $result['detached']) {
                    $changes['assignees'] = ['added' => $result['attached'], 'removed' => $result['detached']];
                }
            }

            if ($changes) {
                $this->activity->log($task->project, 'task.updated', $task,
                    "{$this->activity->actorName()} updated the task \"{$task->title}\".", $changes);
            }
        });

        return $this->show($task);
    }

    /**
     * Move to another column or position. Leaving the first column starts
     * the task and entering a done column finishes it; both need every task
     * it depends on to be finished.
     */
    public function move(MoveTaskRequest $request, Task $task): TaskResource
    {
        $target = BoardColumn::findOrFail($request->validated('column_id'));

        $this->workflow->move($task, $target, $request->validated('position'), $request->user());

        return $this->show($task->refresh());
    }

    /** Soft delete. */
    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('delete', $task);

        $this->activity->log($task->project, 'task.deleted', $task,
            "{$this->activity->actorName()} deleted the task \"{$task->title}\".");
        $task->delete();

        return response()->json(['message' => 'Task deleted.']);
    }

    private function syncAssignees(Task $task, array $userIds, int $assignedBy): array
    {
        return $task->assignees()->sync(
            collect($userIds)->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $assignedBy]])->all()
        );
    }
}

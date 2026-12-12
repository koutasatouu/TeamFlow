<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\AddDependencyRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskDependencies;
use App\Services\TaskWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TaskDependencyController extends Controller
{
    public function __construct(private TaskDependencies $dependencies, private TaskWorkflow $workflow) {}

    /** What this task waits on, what waits on it, and whether it is blocked. */
    public function index(Task $task): JsonResponse
    {
        Gate::authorize('view', $task);

        $blocking = $this->workflow->blockers($task);

        return response()->json([
            'data' => [
                'dependencies' => TaskResource::collection($task->dependencies()->orderBy('tasks.id')->get()),
                'dependents' => TaskResource::collection($task->dependents()->orderBy('tasks.id')->get()),
                'is_blocked' => $blocking->isNotEmpty(),
                'blocking_task_ids' => $blocking->pluck('id'),
            ],
        ]);
    }

    public function store(AddDependencyRequest $request, Task $task): JsonResponse
    {
        $this->dependencies->add($task, Task::findOrFail($request->validated('depends_on_task_id')));

        return $this->index($task)->setStatusCode(201);
    }

    public function destroy(Task $task, Task $dependsOn): JsonResponse
    {
        Gate::authorize('update', $task);

        if (! $this->dependencies->remove($task, $dependsOn)) {
            abort(404, 'This dependency does not exist.');
        }

        return response()->json(['message' => 'Dependency removed.']);
    }
}

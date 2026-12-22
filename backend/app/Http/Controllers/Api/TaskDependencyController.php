<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\AddDependencyRequest;
use App\Models\Project;
use App\Models\Task;
use App\Services\ActivityLogger;
use App\Services\TaskDependencies;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TaskDependencyController extends Controller
{
    public function __construct(
        private readonly TaskDependencies $dependencies,
        private readonly ActivityLogger $logger,
    ) {}

    /** Task yang ditunggu, task yang menunggu, dan status terblokir. */
    public function index(Project $project, int $task): JsonResponse
    {
        return response()->json(['data' => $this->payload($this->find($project, $task))]);
    }

    public function store(AddDependencyRequest $request, Project $project, int $task): JsonResponse
    {
        $t = $this->find($project, $task);
        $prerequisite = Task::where('project_id', $project->id)->find($request->validated('depends_on_task_id'));

        if (! $prerequisite) {
            throw ValidationException::withMessages([
                'depends_on_task_id' => 'Task prasyarat tidak ditemukan di project ini.',
            ]);
        }

        $this->dependencies->assertCanAdd($t, $prerequisite);
        $t->dependencies()->attach($prerequisite->id);

        $this->logger->log($request, $project, 'task', $t->id, 'dependency_added',
            "Task \"{$t->title}\" kini menunggu \"{$prerequisite->title}\"",
            ['after' => ['depends_on_task_id' => $prerequisite->id]]);

        return response()->json(['data' => $this->payload($t)], 201);
    }

    public function destroy(Request $request, Project $project, int $task, int $dependsOn): JsonResponse
    {
        $t = $this->find($project, $task);

        if (! $t->dependencies()->detach($dependsOn)) {
            return response()->json(['message' => 'Dependensi tidak ditemukan.'], 404);
        }

        $this->logger->log($request, $project, 'task', $t->id, 'dependency_removed',
            "Dependensi task \"{$t->title}\" dihapus",
            ['before' => ['depends_on_task_id' => $dependsOn]]);

        return response()->json(null, 204);
    }

    private function payload(Task $task): array
    {
        $blockers = $this->dependencies->blockers($task);
        $columns = ['tasks.id', 'tasks.title', 'tasks.column_id', 'tasks.completed_at'];

        return [
            'dependencies' => $task->dependencies()->orderBy('tasks.id')->get($columns),
            'dependents' => $task->dependents()->orderBy('tasks.id')->get($columns),
            'is_blocked' => $blockers->isNotEmpty(),
            'blocking_task_ids' => $blockers->pluck('id')->values(),
        ];
    }

    private function find(Project $project, int $id): Task
    {
        return Task::where('project_id', $project->id)->findOrFail($id);
    }
}

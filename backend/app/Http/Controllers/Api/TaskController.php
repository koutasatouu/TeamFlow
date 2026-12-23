<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\MoveTaskRequest;
use App\Http\Requests\Task\TaskRequest;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Services\ActivityLogger;
use App\Services\TaskDependencies;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly TaskDependencies $dependencies,
    ) {}

    public function index(Request $request, Project $project): JsonResponse
    {
        $f = $request->validate([
            'column_id' => ['sometimes', 'integer'],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'q' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $tasks = Task::where('project_id', $project->id)
            ->with('assignees:id,name')
            ->when($f['column_id'] ?? null, fn ($q, $v) => $q->where('column_id', $v))
            ->when($f['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            // pencarian memakai binding parameter; whereLike tidak membedakan huruf besar-kecil (ILIKE di PostgreSQL)
            ->when($f['q'] ?? null, fn ($q, $v) => $q->whereLike('title', '%'.addcslashes($v, '%_\\').'%'))
            ->orderBy('column_id')->orderBy('position')
            ->paginate((int) ($f['per_page'] ?? 20));

        return response()->json($tasks);
    }

    public function store(TaskRequest $request, Project $project): JsonResponse
    {
        $task = new Task($request->safe()->except('column_id'));
        $task->project_id = $project->id;
        $task->column_id = $request->validated('column_id');
        $task->created_by = $request->user()->id;
        $task->position = ((int) Task::where('column_id', $task->column_id)->max('position')) + 1;
        $this->applyDoneState($task, BoardColumn::find($task->column_id), $request);
        $task->save();

        $this->logger->log($request, $project, 'task', $task->id, 'created', "Task \"{$task->title}\" dibuat");

        return response()->json(['data' => $task->load('assignees:id,name')], 201);
    }

    public function show(Project $project, int $task): JsonResponse
    {
        return response()->json(['data' => $this->find($project, $task)->load(['creator:id,name', 'column', 'assignees:id,name'])]);
    }

    public function update(TaskRequest $request, Project $project, int $task): JsonResponse
    {
        $t = $this->find($project, $task);
        $t->fill($request->safe()->except('column_id'));

        if ($request->has('column_id') && (int) $request->validated('column_id') !== $t->column_id) {
            return response()->json(['message' => 'Untuk memindah kolom gunakan endpoint /move.'], 422);
        }

        $changes = $t->getDirty();
        $before = array_intersect_key($t->getOriginal(), $changes);
        $t->save();

        if ($changes) {
            $this->logger->log($request, $project, 'task', $t->id, 'updated', "Task \"{$t->title}\" diperbarui",
                ['before' => $before, 'after' => $changes]);
        }

        return response()->json(['data' => $t->load('assignees:id,name')]);
    }

    public function destroy(Request $request, Project $project, int $task): JsonResponse
    {
        $t = $this->find($project, $task);
        $t->delete();
        $this->logger->log($request, $project, 'task', $t->id, 'deleted', "Task \"{$t->title}\" dihapus");

        return response()->json(null, 204);
    }

    /** Pindah kolom dan/atau urutan; kolom selesai mengisi completed_at dan completed_by. */
    public function move(MoveTaskRequest $request, Project $project, int $task): JsonResponse
    {
        $t = $this->find($project, $task);
        $dest = BoardColumn::findOrFail($request->validated('column_id'));
        $fromColumn = $t->column_id;
        $fromPos = $t->position;

        // task tidak boleh masuk kolom selesai selama prasyaratnya belum selesai
        if ($dest->is_done_column && ! $t->completed_at && ($blocking = $this->dependencies->blockers($t))->isNotEmpty()) {
            $names = $blocking->map(fn ($b) => '"'.$b->title.'"')->join(', ', ' dan ');
            $message = "Task belum bisa diselesaikan karena masih menunggu {$names}.";

            return response()->json([
                'message' => $message,
                'errors' => ['column_id' => [$message]],
                'blocking_tasks' => $blocking->map(fn ($b) => ['id' => $b->id, 'title' => $b->title])->values(),
            ], 422);
        }

        DB::transaction(function () use ($request, $t, $dest, $fromColumn, $fromPos) {
            // rapatkan urutan di kolom asal
            Task::where('column_id', $fromColumn)->where('position', '>', $fromPos)->decrement('position');

            $max = (int) Task::where('column_id', $dest->id)->where('id', '!=', $t->id)->max('position');
            $pos = min((int) $request->validated('position', $max + 1), $max + 1);
            Task::where('column_id', $dest->id)->where('id', '!=', $t->id)->where('position', '>=', $pos)->increment('position');

            $t->column_id = $dest->id;
            $t->position = $pos;
            $this->applyDoneState($t, $dest, $request);
            $t->save();
        });

        if ($fromColumn !== $dest->id) {
            $this->logger->log($request, $project, 'task', $t->id, 'moved', "Task \"{$t->title}\" dipindah ke \"{$dest->name}\"",
                ['before' => ['column_id' => $fromColumn], 'after' => ['column_id' => $dest->id]]);
        }

        return response()->json(['data' => $t->fresh('assignees:id,name')]);
    }

    private function applyDoneState(Task $task, ?BoardColumn $column, Request $request): void
    {
        if ($column?->is_done_column) {
            $task->completed_at ??= now();
            $task->completed_by ??= $request->user()->id;
        } else {
            $task->completed_at = null;
            $task->completed_by = null;
            // mulai dikerjakan saat pertama keluar dari kolom paling awal
            if ($column && $task->started_at === null && $task->exists
                && $column->position > 0) {
                $task->started_at = now();
            }
        }
    }

    private function find(Project $project, int $id): Task
    {
        return Task::where('project_id', $project->id)->findOrFail($id);
    }
}

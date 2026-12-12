<?php

namespace App\Services;

use App\Models\BoardColumn;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kanban rules: a task is started when it leaves the project's first column
 * and finished when it enters a done column. Neither may happen while a task
 * it depends on is unfinished.
 */
class TaskWorkflow
{
    public function __construct(private ActivityLogger $activity) {}

    public function move(Task $task, BoardColumn $target, ?int $position, User $user): Task
    {
        $from = $task->column;
        $firstColumnId = $task->project->columns()->value('id');

        $starting = $from->id === $firstColumnId && $target->id !== $firstColumnId;
        $finishing = $target->is_done_column && ! $from->is_done_column;

        if ($starting || $finishing) {
            $this->assertDependenciesDone($task, $finishing ? 'finished' : 'started');
        }

        DB::transaction(function () use ($task, $target, $position, $user, $firstColumnId) {
            $position = $this->makeRoom($task, $target, $position);

            $task->column_id = $target->id;
            $task->position = $position;

            if ($target->id !== $firstColumnId && ! $task->started_at) {
                $task->started_at = now();
            }

            if ($target->is_done_column) {
                $task->completed_at ??= now();
                $task->completed_by ??= $user->id;
            } else {
                $task->completed_at = null;
                $task->completed_by = null;
            }

            $task->save();
        });

        $this->logMove($task, $from, $target);

        return $task;
    }

    /** Sets started_at and completed fields for a task created straight into a column. */
    public function applyColumnState(Task $task, User $user): void
    {
        $column = $task->column;

        if ($column->id !== $task->project->columns()->value('id')) {
            $task->started_at = now();
        }

        if ($column->is_done_column) {
            $task->completed_at = now();
            $task->completed_by = $user->id;
        }
    }

    /** @return Collection<int, Task> tasks this one waits on that are not finished */
    public function blockers(Task $task): Collection
    {
        return $task->dependencies()->whereNull('completed_at')->get(['tasks.id', 'tasks.title']);
    }

    public function assertDependenciesDone(Task $task, string $verb): void
    {
        $blocking = $this->blockers($task);

        if ($blocking->isEmpty()) {
            return;
        }

        $names = $blocking->map(fn ($t) => '"'.$t->title.'"')->join(', ', ' and ');
        $message = "This task cannot be {$verb} yet. It is waiting on {$names}.";

        throw new HttpResponseException(response()->json([
            'message' => $message,
            'errors' => ['column_id' => [$message]],
            'blocking_tasks' => $blocking->map(fn ($t) => ['id' => $t->id, 'title' => $t->title])->values(),
        ], 422));
    }

    /** Puts the task at $position in the column, shifting the tasks below it. */
    private function makeRoom(Task $task, BoardColumn $target, ?int $position): int
    {
        $others = Task::withTrashed()->where('column_id', $target->id)->whereKeyNot($task->id);
        $last = (int) (clone $others)->max('position');

        if ($position === null || $position > $last) {
            return ($others->exists() ? $last + 1 : 0);
        }

        (clone $others)->where('position', '>=', $position)->increment('position');

        return $position;
    }

    private function logMove(Task $task, BoardColumn $from, BoardColumn $to): void
    {
        $project = $task->project;
        $actor = $this->activity->actorName();
        $properties = ['from_column' => $from->only('id', 'name'), 'to_column' => $to->only('id', 'name')];

        if ($from->id !== $to->id) {
            $this->activity->log($project, 'task.moved', $task,
                "{$actor} moved \"{$task->title}\" from {$from->name} to {$to->name}.", $properties);
        }

        if ($to->is_done_column && ! $from->is_done_column) {
            $this->activity->log($project, 'task.completed', $task, "{$actor} completed \"{$task->title}\".", $properties);
        } elseif ($from->is_done_column && ! $to->is_done_column) {
            $this->activity->log($project, 'task.reopened', $task, "{$actor} reopened \"{$task->title}\".", $properties);
        }
    }
}

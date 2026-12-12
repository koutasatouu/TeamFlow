<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Task B depends on task A: B cannot start or finish before A is done. */
class TaskDependencies
{
    public function __construct(private ActivityLogger $activity) {}

    public function add(Task $task, Task $prerequisite): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['depends_on_task_id' => $message]);

        if ($prerequisite->id === $task->id) {
            $fail('A task cannot depend on itself.');
        }

        if ($prerequisite->project_id !== $task->project_id) {
            $fail('Both tasks must be in the same project.');
        }

        if ($task->dependencies()->whereKey($prerequisite->id)->exists()) {
            $fail('This dependency already exists.');
        }

        if ($this->dependsOn($prerequisite->id, $task->id)) {
            $fail("This would create a loop: \"{$prerequisite->title}\" already depends on \"{$task->title}\".");
        }

        $task->dependencies()->attach($prerequisite->id);

        $this->activity->log($task->project, 'dependency.added', $task,
            "{$this->activity->actorName()} made \"{$task->title}\" wait on \"{$prerequisite->title}\".",
            ['depends_on' => $prerequisite->only('id', 'title')]);
    }

    public function remove(Task $task, Task $prerequisite): bool
    {
        if (! $task->dependencies()->detach($prerequisite->id)) {
            return false;
        }

        $this->activity->log($task->project, 'dependency.removed', $task,
            "{$this->activity->actorName()} removed the wait of \"{$task->title}\" on \"{$prerequisite->title}\".",
            ['depends_on' => $prerequisite->only('id', 'title')]);

        return true;
    }

    /** Whether $fromId waits on $targetId, directly or through other tasks. */
    private function dependsOn(int $fromId, int $targetId): bool
    {
        $seen = [];
        $queue = [$fromId];

        while ($queue) {
            $next = DB::table('task_dependencies')->whereIn('task_id', $queue)->pluck('depends_on_task_id')->map(fn ($id) => (int) $id)->all();

            if (in_array($targetId, $next, true)) {
                return true;
            }

            $seen = array_merge($seen, $queue);
            $queue = array_values(array_diff(array_unique($next), $seen));
        }

        return false;
    }
}

<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Task B bergantung pada task A: B tidak boleh selesai sebelum A selesai. */
class TaskDependencies
{
    /** @throws ValidationException bila dependensi tidak valid (diri sendiri, beda project, duplikat, siklus) */
    public function assertCanAdd(Task $task, Task $prerequisite): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['depends_on_task_id' => $message]);

        if ($prerequisite->id === $task->id) {
            $fail('Task tidak bisa bergantung pada dirinya sendiri.');
        }

        if ($prerequisite->project_id !== $task->project_id) {
            $fail('Kedua task harus berada di project yang sama.');
        }

        if ($task->dependencies()->whereKey($prerequisite->id)->exists()) {
            $fail('Dependensi ini sudah ada.');
        }

        if ($this->dependsOn($prerequisite->id, $task->id)) {
            $fail("Dependensi ini membentuk siklus: \"{$prerequisite->title}\" sudah bergantung pada \"{$task->title}\".");
        }
    }

    /** Prasyarat yang belum selesai; task prasyarat yang sudah dihapus tidak dihitung. */
    public function blockers(Task $task): Collection
    {
        return $task->dependencies()->whereNull('tasks.completed_at')->orderBy('tasks.id')->get(['tasks.id', 'tasks.title']);
    }

    /** Apakah $fromId menunggu $targetId, langsung maupun lewat task lain. */
    private function dependsOn(int $fromId, int $targetId): bool
    {
        $seen = [];
        $queue = [$fromId];

        while ($queue) {
            $next = DB::table('task_dependencies')->whereIn('task_id', $queue)->pluck('depends_on_task_id')
                ->map(fn ($id) => (int) $id)->all();

            if (in_array($targetId, $next, true)) {
                return true;
            }

            $seen = array_merge($seen, $queue);
            $queue = array_values(array_diff(array_unique($next), $seen));
        }

        return false;
    }
}

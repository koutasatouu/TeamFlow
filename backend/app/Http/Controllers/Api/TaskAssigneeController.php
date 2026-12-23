<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\AddAssigneeRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAssignee;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TaskAssigneeController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /** Hanya anggota project (peran apa pun) yang bisa ditunjuk. */
    public function store(AddAssigneeRequest $request, Project $project, int $task): JsonResponse
    {
        $t = $this->find($project, $task);
        $user = $project->members()->find($request->validated('user_id'));

        if (! $user) {
            throw ValidationException::withMessages([
                'user_id' => 'Penanggung jawab harus anggota project ini.',
            ]);
        }

        // unique(task_id, user_id) menjaga dari penugasan ganda, termasuk saat dua request bersamaan
        $added = TaskAssignee::insertOrIgnore([
            'task_id' => $t->id, 'user_id' => $user->id, 'assigned_by' => $request->user()->id,
        ]);
        if (! $added) {
            return response()->json(['message' => 'Pengguna sudah menjadi penanggung jawab task ini.'], 409);
        }

        $this->logger->log($request, $project, 'task', $t->id, 'assignee_added',
            "{$user->name} ditunjuk sebagai penanggung jawab task \"{$t->title}\"",
            ['after' => ['user_id' => $user->id]]);

        return response()->json(['data' => $t->load('assignees:id,name')], 201);
    }

    /** Orang yang sudah keluar dari project tetap bisa dilepas dari task. */
    public function destroy(Request $request, Project $project, int $task, int $user): JsonResponse
    {
        $t = $this->find($project, $task);

        if (! $t->assignees()->detach($user)) {
            return response()->json(['message' => 'Penanggung jawab tidak ditemukan.'], 404);
        }

        $name = User::withTrashed()->whereKey($user)->value('name');
        $this->logger->log($request, $project, 'task', $t->id, 'assignee_removed',
            "{$name} dilepas dari penanggung jawab task \"{$t->title}\"",
            ['before' => ['user_id' => $user]]);

        return response()->json(null, 204);
    }

    private function find(Project $project, int $id): Task
    {
        return Task::where('project_id', $project->id)->findOrFail($id);
    }
}

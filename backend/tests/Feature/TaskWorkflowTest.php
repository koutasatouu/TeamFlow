<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private User $viewer;

    private Project $project;

    /** @var array{todo: int, doing: int, done: int} */
    private array $col;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->owner, $this->member, $this->viewer] = User::factory()->count(3)->create()->all();

        $data = $this->as($this->owner, 'post', '/api/projects', ['name' => 'Proyek Kanban'])->json('data');
        $this->project = Project::findOrFail($data['id']);
        $this->col = [
            'todo' => $data['columns'][0]['id'],
            'doing' => $data['columns'][1]['id'],
            'done' => $data['columns'][2]['id'],
        ];

        $this->as($this->owner, 'post', "/api/projects/{$this->project->id}/members", ['email' => $this->member->email, 'role' => 'member']);
        $this->as($this->owner, 'post', "/api/projects/{$this->project->id}/members", ['email' => $this->viewer->email, 'role' => 'viewer']);
    }

    private function as(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->json($method, $uri, $data, ['Authorization' => 'Bearer '.JWTAuth::fromUser($user)]);
    }

    private function task(string $title, array $data = []): int
    {
        return $this->as($this->member, 'post', "/api/projects/{$this->project->id}/tasks", $data + ['title' => $title])
            ->assertCreated()
            ->json('data.id');
    }

    private function move(int $taskId, string $column, ?int $position = null, ?User $user = null): TestResponse
    {
        $data = ['column_id' => $this->col[$column]] + ($position === null ? [] : ['position' => $position]);

        return $this->as($user ?? $this->member, 'patch', "/api/tasks/$taskId/move", $data);
    }

    private function dependOn(int $taskId, int $prerequisiteId): TestResponse
    {
        return $this->as($this->member, 'post', "/api/tasks/$taskId/dependencies", ['depends_on_task_id' => $prerequisiteId]);
    }

    // Moving

    public function test_moving_sets_started_and_completed(): void
    {
        $id = $this->task('Desain database');

        $this->move($id, 'doing')
            ->assertOk()
            ->assertJsonPath('data.column_id', $this->col['doing'])
            ->assertJsonPath('data.started_at', fn ($v) => $v !== null)
            ->assertJsonPath('data.completed_at', null);

        $this->move($id, 'done')->assertOk()->assertJsonPath('data.completed_at', fn ($v) => $v !== null);
        $this->assertSame($this->member->id, Task::find($id)->completed_by);

        // Moving out of Done reopens the task.
        $this->move($id, 'doing')->assertOk()->assertJsonPath('data.completed_at', null);
        $this->assertNull(Task::find($id)->completed_by);
    }

    public function test_move_permissions_and_validation(): void
    {
        $id = $this->task('Tugas');
        $otherColumn = $this->as($this->viewer, 'post', '/api/projects', ['name' => 'Lain'])->json('data.columns.0.id');

        $this->move($id, 'doing', user: $this->viewer)->assertForbidden();
        $this->as($this->member, 'patch', "/api/tasks/$id/move", ['column_id' => $otherColumn])
            ->assertUnprocessable()->assertJsonValidationErrors('column_id');
        $this->as($this->member, 'patch', "/api/tasks/$id/move", [])
            ->assertUnprocessable()->assertJsonValidationErrors('column_id');
    }

    public function test_move_to_a_position_shifts_other_tasks(): void
    {
        $a = $this->task('Tugas A');
        $b = $this->task('Tugas B');
        $c = $this->task('Tugas C', ['column_id' => $this->col['doing']]);

        $this->move($c, 'todo', 0)->assertOk()->assertJsonPath('data.position', 0);

        $order = Task::where('column_id', $this->col['todo'])->orderBy('position')->pluck('id')->all();
        $this->assertSame([$c, $a, $b], $order);
    }

    public function test_task_created_in_done_column_is_completed(): void
    {
        $id = $this->task('Sudah selesai', ['column_id' => $this->col['done']]);

        $task = Task::find($id);
        $this->assertNotNull($task->completed_at);
        $this->assertNotNull($task->started_at);
    }

    // Dependencies

    public function test_dependency_blocks_start_and_finish_until_done(): void
    {
        $a = $this->task('Rancang ERD');
        $b = $this->task('Buat migrasi');
        $this->dependOn($b, $a)->assertCreated()->assertJsonPath('data.is_blocked', true);

        $this->move($b, 'doing')
            ->assertUnprocessable()
            ->assertJsonPath('blocking_tasks.0.id', $a)
            ->assertJsonPath('message', 'This task cannot be started yet. It is waiting on "Rancang ERD".');

        $this->move($b, 'done')->assertUnprocessable()->assertJsonPath('blocking_tasks.0.title', 'Rancang ERD');

        $this->move($a, 'done')->assertOk();

        $this->as($this->viewer, 'get', "/api/tasks/$b/dependencies")
            ->assertOk()
            ->assertJsonPath('data.is_blocked', false)
            ->assertJsonPath('data.dependencies.0.id', $a);
        $this->move($b, 'doing')->assertOk();
        $this->move($b, 'done')->assertOk();
    }

    public function test_reordering_inside_the_first_column_is_not_blocked(): void
    {
        $a = $this->task('Tugas A');
        $b = $this->task('Tugas B');
        $this->dependOn($b, $a);

        $this->move($b, 'todo', 0)->assertOk();
    }

    public function test_dependency_rules(): void
    {
        $a = $this->task('Tugas A');
        $b = $this->task('Tugas B');
        $c = $this->task('Tugas C');
        $foreign = $this->as($this->owner, 'post', '/api/projects', ['name' => 'Lain'])->json('data.id');
        $foreignTask = $this->as($this->owner, 'post', "/api/projects/$foreign/tasks", ['title' => 'Asing'])->json('data.id');

        $this->dependOn($a, $a)->assertUnprocessable()->assertJsonValidationErrors('depends_on_task_id');
        $this->dependOn($a, $foreignTask)->assertUnprocessable()->assertJsonValidationErrors('depends_on_task_id');

        $this->dependOn($b, $a)->assertCreated();
        $this->dependOn($b, $a)->assertUnprocessable();
        $this->dependOn($c, $b)->assertCreated();

        // A -> C would close the loop C -> B -> A.
        $this->dependOn($a, $c)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['depends_on_task_id' => 'loop']);

        $this->as($this->viewer, 'post', "/api/tasks/$c/dependencies", ['depends_on_task_id' => $a])->assertForbidden();
        $this->as($this->viewer, 'get', "/api/tasks/$a/dependencies")->assertOk()->assertJsonPath('data.dependents.0.id', $b);
    }

    public function test_removing_a_dependency_unblocks_the_task(): void
    {
        $a = $this->task('Tugas A');
        $b = $this->task('Tugas B');
        $this->dependOn($b, $a);

        $this->as($this->viewer, 'delete', "/api/tasks/$b/dependencies/$a")->assertForbidden();
        $this->as($this->member, 'delete', "/api/tasks/$b/dependencies/$a")->assertOk();
        $this->as($this->member, 'delete', "/api/tasks/$b/dependencies/$a")->assertNotFound();

        $this->move($b, 'done')->assertOk();
    }

    public function test_deleted_prerequisite_no_longer_blocks(): void
    {
        $a = $this->task('Tugas A');
        $b = $this->task('Tugas B');
        $this->dependOn($b, $a);

        $this->as($this->member, 'delete', "/api/tasks/$a")->assertOk();

        $this->move($b, 'done')->assertOk();
    }

    // Activity log

    public function test_important_events_are_logged(): void
    {
        $a = $this->task('Tugas A');
        $b = $this->task('Tugas B');
        $this->as($this->member, 'patch', "/api/tasks/$a", ['priority' => 'urgent', 'assignee_ids' => [$this->member->id]]);
        $this->dependOn($b, $a);
        $this->move($a, 'done');
        $this->move($a, 'doing');
        $this->as($this->member, 'post', "/api/tasks/$a/comments", ['body' => 'Halo']);
        $this->as($this->owner, 'patch', "/api/projects/{$this->project->id}/members/{$this->viewer->id}", ['role' => 'member']);
        $this->as($this->member, 'delete', "/api/tasks/$b");

        $actions = ActivityLog::where('project_id', $this->project->id)->orderBy('id')->pluck('action')->all();

        $this->assertSame([
            'project.created', 'member.added', 'member.added',
            'task.created', 'task.created', 'task.updated', 'dependency.added',
            'task.moved', 'task.completed', 'task.moved', 'task.reopened',
            'comment.created', 'member.role_changed', 'task.deleted',
        ], $actions);

        $updated = ActivityLog::where('action', 'task.updated')->first();
        $this->assertSame('medium', $updated->properties['before']['priority']);
        $this->assertSame('urgent', $updated->properties['after']['priority']);
        $this->assertSame([$this->member->id], $updated->properties['assignees']['added']);
        $this->assertSame($this->member->id, $updated->user_id);
        $this->assertSame('task', $updated->subject_type);

        $moved = ActivityLog::where('action', 'task.moved')->first();
        $this->assertSame('To Do', $moved->properties['from_column']['name']);
        $this->assertSame('Done', $moved->properties['to_column']['name']);
    }

    public function test_blocked_move_is_not_logged(): void
    {
        $a = $this->task('Tugas A');
        $b = $this->task('Tugas B');
        $this->dependOn($b, $a);
        $this->move($b, 'done')->assertUnprocessable();

        $this->assertDatabaseMissing('activity_logs', ['action' => 'task.moved']);
    }

    public function test_activity_feed_is_paginated_and_filtered(): void
    {
        $id = $this->task('Tugas A');
        $this->move($id, 'doing');
        $url = "/api/projects/{$this->project->id}/activities";

        $this->as($this->viewer, 'get', "$url?per_page=2")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.action', 'task.moved')
            ->assertJsonPath('data.0.user.id', $this->member->id)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonStructure(['data' => [['id', 'action', 'description', 'user', 'subject_type', 'subject_id', 'properties', 'created_at']], 'links', 'meta']);

        $this->as($this->viewer, 'get', "$url?action=member.added")->assertJsonCount(2, 'data');
        $this->as($this->viewer, 'get', "$url?subject_type=task&subject_id=$id")->assertJsonCount(2, 'data');

        $outsider = User::factory()->create();
        $this->as($outsider, 'get', $url)->assertNotFound();
    }
}

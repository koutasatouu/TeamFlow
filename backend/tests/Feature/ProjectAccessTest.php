<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ProjectAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private User $viewer;

    private User $outsider;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->owner, $this->member, $this->viewer, $this->outsider] = User::factory()->count(4)->create()->all();

        $id = $this->as($this->owner, 'post', '/api/projects', ['name' => 'Tugas Besar PWD'])->assertCreated()->json('data.id');
        $this->project = Project::findOrFail($id);

        $this->as($this->owner, 'post', "/api/projects/$id/members", ['email' => $this->member->email, 'role' => 'member'])->assertCreated();
        $this->as($this->owner, 'post', "/api/projects/$id/members", ['email' => $this->viewer->email, 'role' => 'viewer'])->assertCreated();
    }

    private function as(?User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $headers = $user ? ['Authorization' => 'Bearer '.JWTAuth::fromUser($user)] : [];

        return $this->json($method, $uri, $data, $headers);
    }

    private function createTask(User $user, array $data = []): TestResponse
    {
        return $this->as($user, 'post', "/api/projects/{$this->project->id}/tasks", $data + ['title' => 'Buat ERD']);
    }

    // Projects

    public function test_new_project_has_owner_and_default_columns(): void
    {
        $this->as($this->owner, 'get', "/api/projects/{$this->project->id}")
            ->assertOk()
            ->assertJsonPath('data.my_role', 'owner')
            ->assertJsonPath('data.members_count', 3)
            ->assertJsonPath('data.columns.0.name', 'To Do')
            ->assertJsonPath('data.columns.1.name', 'In Progress')
            ->assertJsonPath('data.columns.2.name', 'Done')
            ->assertJsonPath('data.columns.2.is_done_column', true);
    }

    public function test_project_list_only_shows_own_projects(): void
    {
        $this->as($this->outsider, 'post', '/api/projects', ['name' => 'Proyek Lain'])->assertCreated();

        $this->as($this->viewer, 'get', '/api/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.my_role', 'viewer');
    }

    public function test_project_input_is_validated_and_sanitized(): void
    {
        $this->as($this->owner, 'post', '/api/projects', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->as($this->owner, 'post', '/api/projects', ['name' => 'X', 'start_date' => '2026-12-10', 'deadline' => '2026-12-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'deadline']);

        $this->as($this->owner, 'post', '/api/projects', ['name' => '<script>alert(1)</script>Proyek <b>Web</b>'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'alert(1)Proyek Web');
    }

    public function test_outsider_cannot_see_the_project(): void
    {
        $id = $this->project->id;

        $this->as($this->outsider, 'get', "/api/projects/$id")->assertNotFound();
        $this->as($this->outsider, 'patch', "/api/projects/$id", ['name' => 'Diretas'])->assertNotFound();
        $this->as($this->outsider, 'get', "/api/projects/$id/columns")->assertNotFound();
        $this->as($this->outsider, 'get', "/api/projects/$id/tasks")->assertNotFound();
        $this->createTask($this->outsider)->assertNotFound();
    }

    public function test_guest_gets_401_and_bad_ids_get_404(): void
    {
        $this->as(null, 'get', '/api/projects/999999')->assertUnauthorized();
        $this->as($this->owner, 'get', '/api/projects/abc')->assertNotFound();
        $this->as($this->owner, 'get', '/api/projects/999999')->assertNotFound();
    }

    public function test_only_owner_can_update_or_delete_the_project(): void
    {
        $id = $this->project->id;

        $this->as($this->member, 'patch', "/api/projects/$id", ['name' => 'Baru'])->assertForbidden();
        $this->as($this->viewer, 'delete', "/api/projects/$id")->assertForbidden();

        $this->as($this->owner, 'patch', "/api/projects/$id", ['name' => 'Baru', 'status' => 'archived'])
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');

        $this->as($this->owner, 'delete', "/api/projects/$id")->assertOk();
        $this->assertSoftDeleted('projects', ['id' => $id]);
        $this->as($this->owner, 'get', "/api/projects/$id")->assertNotFound();
    }

    // Members

    public function test_owner_manages_members(): void
    {
        $id = $this->project->id;

        $this->as($this->owner, 'post', "/api/projects/$id/members", ['email' => $this->member->email, 'role' => 'member'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->as($this->owner, 'post', "/api/projects/$id/members", ['email' => 'nobody@example.com', 'role' => 'member'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->as($this->owner, 'post', "/api/projects/$id/members", ['email' => $this->outsider->email, 'role' => 'owner'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');

        $this->as($this->owner, 'patch', "/api/projects/$id/members/{$this->viewer->id}", ['role' => 'member'])
            ->assertOk()->assertJsonPath('data.role', 'member');
        $this->as($this->owner, 'patch', "/api/projects/$id/members/{$this->owner->id}", ['role' => 'viewer'])
            ->assertUnprocessable();
        $this->as($this->owner, 'delete', "/api/projects/$id/members/{$this->owner->id}")->assertUnprocessable();

        $this->as($this->owner, 'get', "/api/projects/$id/members")
            ->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.0.role', 'owner');
    }

    public function test_members_and_viewers_cannot_manage_members(): void
    {
        $id = $this->project->id;

        $this->as($this->member, 'post', "/api/projects/$id/members", ['email' => $this->outsider->email, 'role' => 'member'])->assertForbidden();
        $this->as($this->member, 'patch', "/api/projects/$id/members/{$this->viewer->id}", ['role' => 'member'])->assertForbidden();
        $this->as($this->viewer, 'delete', "/api/projects/$id/members/{$this->member->id}")->assertForbidden();
    }

    public function test_member_can_leave_and_loses_assignments(): void
    {
        $taskId = $this->createTask($this->owner, ['assignee_ids' => [$this->member->id]])->json('data.id');

        $this->as($this->member, 'delete', "/api/projects/{$this->project->id}/members/{$this->member->id}")->assertOk();

        $this->assertDatabaseMissing('task_assignees', ['task_id' => $taskId, 'user_id' => $this->member->id]);
        $this->as($this->member, 'get', "/api/projects/{$this->project->id}")->assertNotFound();
    }

    public function test_demoting_to_viewer_removes_assignments(): void
    {
        $taskId = $this->createTask($this->owner, ['assignee_ids' => [$this->member->id]])->json('data.id');

        $this->as($this->owner, 'patch', "/api/projects/{$this->project->id}/members/{$this->member->id}", ['role' => 'viewer'])->assertOk();

        $this->assertDatabaseMissing('task_assignees', ['task_id' => $taskId, 'user_id' => $this->member->id]);
    }

    // Columns

    public function test_only_owner_manages_columns(): void
    {
        $id = $this->project->id;

        $this->as($this->member, 'post', "/api/projects/$id/columns", ['name' => 'Review'])->assertForbidden();

        $columnId = $this->as($this->owner, 'post', "/api/projects/$id/columns", ['name' => 'Review'])
            ->assertCreated()->assertJsonPath('data.position', 3)->json('data.id');

        $this->as($this->member, 'patch', "/api/columns/$columnId", ['name' => 'QA'])->assertForbidden();
        $this->as($this->owner, 'patch', "/api/columns/$columnId", ['name' => 'QA'])->assertOk()->assertJsonPath('data.name', 'QA');
        $this->as($this->owner, 'delete', "/api/columns/$columnId")->assertOk();
    }

    public function test_column_with_tasks_cannot_be_deleted(): void
    {
        $columnId = $this->createTask($this->member)->json('data.column_id');

        $this->as($this->owner, 'delete', "/api/columns/$columnId")->assertUnprocessable();
    }

    public function test_board_shows_columns_with_tasks(): void
    {
        $this->createTask($this->member, ['title' => 'Tugas A']);

        $this->as($this->viewer, 'get', "/api/projects/{$this->project->id}/columns")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.tasks.0.title', 'Tugas A');
    }

    // Tasks

    public function test_members_create_tasks_and_viewers_cannot(): void
    {
        $this->createTask($this->viewer)->assertForbidden();

        $this->createTask($this->member, [
            'title' => '<i>Rancang</i> API',
            'description' => 'Endpoint auth',
            'priority' => 'high',
            'weight' => 4,
            'due_date' => '2026-12-20',
            'assignee_ids' => [$this->member->id, $this->owner->id],
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Rancang API')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.weight', 4)
            ->assertJsonPath('data.due_date', '2026-12-20')
            ->assertJsonPath('data.creator.id', $this->member->id)
            ->assertJsonCount(2, 'data.assignees');
    }

    public function test_task_input_is_validated(): void
    {
        $other = $this->as($this->outsider, 'post', '/api/projects', ['name' => 'Lain'])->json('data.columns.0.id');

        $this->createTask($this->member, ['priority' => 'super', 'weight' => 9, 'due_date' => 'besok', 'column_id' => $other])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['priority', 'weight', 'due_date', 'column_id']);

        $this->createTask($this->member, ['assignee_ids' => [$this->viewer->id, $this->outsider->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['assignee_ids.0', 'assignee_ids.1']);
    }

    public function test_task_update_and_filters(): void
    {
        $taskId = $this->createTask($this->member)->json('data.id');
        $this->createTask($this->member, ['title' => 'Tugas Lain', 'priority' => 'low']);

        $this->as($this->viewer, 'patch', "/api/tasks/$taskId", ['title' => 'Ubah'])->assertForbidden();
        $this->as($this->owner, 'patch', "/api/tasks/$taskId", ['priority' => 'urgent', 'assignee_ids' => [$this->member->id]])
            ->assertOk()
            ->assertJsonPath('data.title', 'Buat ERD')
            ->assertJsonPath('data.priority', 'urgent')
            ->assertJsonPath('data.assignees.0.id', $this->member->id);

        $base = "/api/projects/{$this->project->id}/tasks";
        $this->as($this->viewer, 'get', $base)->assertOk()->assertJsonCount(2, 'data');
        $this->as($this->viewer, 'get', "$base?priority=urgent")->assertJsonCount(1, 'data');
        $this->as($this->viewer, 'get', "$base?assignee_id={$this->member->id}")->assertJsonCount(1, 'data');
        $this->as($this->viewer, 'get', "$base?search=lain")->assertJsonCount(1, 'data');
        $this->as($this->viewer, 'get', "/api/tasks/$taskId")->assertOk();
        $this->as($this->outsider, 'get', "/api/tasks/$taskId")->assertNotFound();
    }

    public function test_task_delete_rules(): void
    {
        $byOwner = $this->createTask($this->owner)->json('data.id');
        $byMember = $this->createTask($this->member)->json('data.id');

        $this->as($this->member, 'delete', "/api/tasks/$byOwner")->assertForbidden();
        $this->as($this->viewer, 'delete', "/api/tasks/$byMember")->assertForbidden();
        $this->as($this->member, 'delete', "/api/tasks/$byMember")->assertOk();
        $this->as($this->owner, 'delete', "/api/tasks/$byOwner")->assertOk();

        $this->assertSoftDeleted('tasks', ['id' => $byOwner]);
        $this->as($this->owner, 'get', "/api/tasks/$byOwner")->assertNotFound();
    }

    public function test_tasks_of_a_deleted_project_are_gone(): void
    {
        $taskId = $this->createTask($this->member)->json('data.id');
        $this->as($this->owner, 'delete', "/api/projects/{$this->project->id}")->assertOk();

        $this->as($this->owner, 'get', "/api/tasks/$taskId")->assertNotFound();
        $this->as($this->owner, 'post', "/api/tasks/$taskId/comments", ['body' => 'Halo'])->assertNotFound();
    }

    // Comments

    public function test_comment_rules(): void
    {
        $taskId = $this->createTask($this->member)->json('data.id');
        $url = "/api/tasks/$taskId/comments";

        $this->as($this->viewer, 'post', $url, ['body' => 'Saya ikut'])->assertForbidden();
        $this->as($this->outsider, 'post', $url, ['body' => 'Halo'])->assertNotFound();
        $this->as($this->member, 'post', $url, ['body' => '   '])->assertUnprocessable();

        $commentId = $this->as($this->member, 'post', $url, ['body' => 'Sudah <b>dikerjakan</b>'])
            ->assertCreated()
            ->assertJsonPath('data.body', 'Sudah dikerjakan')
            ->assertJsonPath('data.author.id', $this->member->id)
            ->json('data.id');

        $this->as($this->owner, 'post', $url, ['body' => 'Mantap', 'parent_id' => $commentId])
            ->assertCreated()->assertJsonPath('data.parent_id', $commentId);

        $this->as($this->viewer, 'get', $url)->assertOk()->assertJsonCount(2, 'data');

        $this->as($this->owner, 'patch', "/api/comments/$commentId", ['body' => 'Diubah'])->assertForbidden();
        $this->as($this->member, 'patch', "/api/comments/$commentId", ['body' => 'Diubah'])
            ->assertOk()->assertJsonPath('data.body', 'Diubah')->assertJsonPath('data.edited_at', fn ($v) => $v !== null);

        $this->as($this->viewer, 'delete', "/api/comments/$commentId")->assertForbidden();
        $this->as($this->owner, 'delete', "/api/comments/$commentId")->assertOk();
        $this->assertSoftDeleted('comments', ['id' => $commentId]);
    }

    public function test_reply_must_belong_to_the_same_task(): void
    {
        $taskA = $this->createTask($this->member)->json('data.id');
        $taskB = $this->createTask($this->member, ['title' => 'Tugas B'])->json('data.id');
        $commentA = $this->as($this->member, 'post', "/api/tasks/$taskA/comments", ['body' => 'Di A'])->json('data.id');

        $this->as($this->member, 'post', "/api/tasks/$taskB/comments", ['body' => 'Balas', 'parent_id' => $commentA])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    }
}

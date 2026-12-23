<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BoardColumn;
use App\Models\ProjectMember;
use App\Models\TaskAssignee;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskAssigneeTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $member;
    private User $viewer;
    private User $outsider;
    private int $pid;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->member, $this->viewer, $this->outsider] = User::factory()->count(4)->create()->all();
        $this->pid = $this->postJson('/api/projects', ['name' => 'P'], $this->h($this->owner))->json('data.id');
        ProjectMember::create(['project_id' => $this->pid, 'user_id' => $this->member->id, 'role' => 'member']);
        ProjectMember::create(['project_id' => $this->pid, 'user_id' => $this->viewer->id, 'role' => 'viewer']);
    }

    private function h(User $u): array
    {
        app('auth')->forgetGuards();

        return ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($u)];
    }

    private function task(string $title = 'T', ?int $project = null): int
    {
        $project ??= $this->pid;
        $col = BoardColumn::where('project_id', $project)->orderBy('position')->value('id');

        return $this->postJson("/api/projects/$project/tasks", ['title' => $title, 'column_id' => $col], $this->h($this->owner))
            ->assertCreated()->assertJsonPath('data.assignees', [])->json('data.id');
    }

    private function assign(int $task, mixed $userId, ?User $as = null)
    {
        return $this->postJson("/api/projects/{$this->pid}/tasks/$task/assignees", ['user_id' => $userId], $this->h($as ?? $this->member));
    }

    private function unassign(int $task, int $userId, ?User $as = null)
    {
        return $this->deleteJson("/api/projects/{$this->pid}/tasks/$task/assignees/$userId", [], $this->h($as ?? $this->member));
    }

    public function test_assign_and_unassign_members(): void
    {
        $t = $this->task();
        $owner = ['id' => $this->owner->id, 'name' => $this->owner->name];
        $member = ['id' => $this->member->id, 'name' => $this->member->name];

        $this->assign($t, $this->member->id)->assertCreated()
            ->assertJsonPath('data.id', $t)
            ->assertJsonPath('data.assignees', [$member]);
        $this->assign($t, $this->owner->id)->assertCreated()->assertJsonPath('data.assignees', [$member, $owner]);
        $this->assertDatabaseHas('task_assignees', ['task_id' => $t, 'user_id' => $this->owner->id, 'assigned_by' => $this->member->id]);
        $this->assertNotNull(TaskAssignee::first()->assigned_at);

        $this->unassign($t, $this->member->id)->assertNoContent();
        $this->getJson("/api/projects/{$this->pid}/tasks/$t", $this->h($this->viewer))
            ->assertOk()->assertJsonPath('data.assignees', [$owner]);
        $this->unassign($t, $this->member->id)->assertNotFound();
    }

    public function test_task_responses_include_assignees(): void
    {
        $t = $this->task('Ada');
        $this->task('Kosong');
        $this->assign($t, $this->member->id)->assertCreated();
        $expected = [['id' => $this->member->id, 'name' => $this->member->name]];
        $base = "/api/projects/{$this->pid}";

        $this->getJson("$base/tasks", $this->h($this->viewer))->assertOk()
            ->assertJsonPath('data.0.assignees', $expected)
            ->assertJsonPath('data.1.assignees', []);
        $this->getJson("$base/tasks/$t", $this->h($this->viewer))->assertOk()->assertJsonPath('data.assignees', $expected);
        $this->getJson("$base/columns", $this->h($this->viewer))->assertOk()->assertJsonPath('data.0.tasks.0.assignees', $expected);
        $this->patchJson("$base/tasks/$t", ['title' => 'Baru'], $this->h($this->member))->assertOk()->assertJsonPath('data.assignees', $expected);
        $done = BoardColumn::where('project_id', $this->pid)->where('is_done_column', true)->value('id');
        $this->postJson("$base/tasks/$t/move", ['column_id' => $done], $this->h($this->member))->assertOk()->assertJsonPath('data.assignees', $expected);
    }

    public function test_list_and_board_load_assignees_without_n_plus_one(): void
    {
        $count = function (string $path): int {
            $headers = $this->h($this->viewer);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson("/api/projects/{$this->pid}/$path", $headers)->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->assign($this->task(), $this->member->id)->assertCreated();
        $before = [$count('tasks'), $count('columns')];
        foreach (range(1, 4) as $i) {
            $this->assign($this->task("T$i"), $this->member->id)->assertCreated();
        }

        $this->assertSame($before, [$count('tasks'), $count('columns')]);
    }

    public function test_only_project_members_can_be_assigned(): void
    {
        $t = $this->task();

        foreach ([$this->outsider->id, 999999, null, 'abc'] as $invalid) {
            $this->assign($t, $invalid)->assertStatus(422)->assertJsonValidationErrors('user_id');
        }
        $this->assertDatabaseCount('task_assignees', 0);

        // viewer juga anggota project, jadi boleh ditunjuk
        $this->assign($t, $this->viewer->id)->assertCreated();
        $this->assign($t, $this->viewer->id)->assertStatus(409);
        $this->assertDatabaseCount('task_assignees', 1);
    }

    public function test_former_member_can_be_unassigned_but_not_reassigned(): void
    {
        $t = $this->task();
        $this->assign($t, $this->member->id)->assertCreated();
        $this->deleteJson("/api/projects/{$this->pid}/members/{$this->member->id}", [], $this->h($this->owner))->assertNoContent();

        $this->unassign($t, $this->member->id, $this->owner)->assertNoContent();
        $this->assign($t, $this->member->id, $this->owner)->assertStatus(422);
    }

    public function test_viewer_and_outsider_cannot_change_assignees(): void
    {
        $t = $this->task();
        $this->assign($t, $this->member->id)->assertCreated();

        foreach ([$this->viewer, $this->outsider] as $user) {
            $this->assign($t, $this->owner->id, $user)->assertForbidden();
            $this->unassign($t, $this->member->id, $user)->assertForbidden();
        }
        // viewer tidak bisa menunjuk dirinya sendiri
        $this->assign($t, $this->viewer->id, $this->viewer)->assertForbidden();
        app('auth')->forgetGuards();
        $this->postJson("/api/projects/{$this->pid}/tasks/$t/assignees", ['user_id' => $this->owner->id], ['Authorization' => ''])->assertUnauthorized();
        $this->assertSame([$this->member->id], TaskAssignee::pluck('user_id')->all());
    }

    public function test_task_of_another_project_is_not_reachable(): void
    {
        $other = $this->postJson('/api/projects', ['name' => 'Lain'], $this->h($this->owner))->json('data.id');
        $foreign = $this->task('Asing', $other);
        TaskAssignee::create(['task_id' => $foreign, 'user_id' => $this->owner->id]);

        $this->assign($foreign, $this->member->id)->assertNotFound();
        $this->unassign($foreign, $this->owner->id)->assertNotFound();
        $this->assertDatabaseCount('task_assignees', 1);
    }

    public function test_assignee_changes_are_logged(): void
    {
        $t = $this->task();
        $this->assign($t, $this->member->id)->assertCreated();
        $this->unassign($t, $this->member->id)->assertNoContent();

        $logs = ActivityLog::where('subject_type', 'task')->where('subject_id', $t)->where('action', 'like', 'assignee_%')->orderBy('id')->get();
        $this->assertSame(['assignee_added', 'assignee_removed'], $logs->pluck('action')->all());
        $this->assertStringContainsString($this->member->name, $logs[1]->description);
    }
}

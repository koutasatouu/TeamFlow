<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BoardColumn;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDependencyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $member;
    private User $viewer;
    private User $outsider;
    private int $pid;
    private array $cols;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->member, $this->viewer, $this->outsider] = User::factory()->count(4)->create()->all();
        $this->pid = $this->postJson('/api/projects', ['name' => 'P'], $this->h($this->owner))->json('data.id');
        ProjectMember::create(['project_id' => $this->pid, 'user_id' => $this->member->id, 'role' => 'member']);
        ProjectMember::create(['project_id' => $this->pid, 'user_id' => $this->viewer->id, 'role' => 'viewer']);
        $this->cols = BoardColumn::where('project_id', $this->pid)->orderBy('position')->pluck('id')->all();
    }

    private function h(User $u): array
    {
        app('auth')->forgetGuards();

        return ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($u)];
    }

    private function task(string $title, ?int $project = null): int
    {
        $project ??= $this->pid;
        $col = BoardColumn::where('project_id', $project)->orderBy('position')->value('id');

        return $this->postJson("/api/projects/$project/tasks", ['title' => $title, 'column_id' => $col], $this->h($project === $this->pid ? $this->member : $this->owner))
            ->assertCreated()->json('data.id');
    }

    private function dependOn(int $task, int $prerequisite, ?User $as = null)
    {
        return $this->postJson("/api/projects/{$this->pid}/tasks/$task/dependencies", ['depends_on_task_id' => $prerequisite], $this->h($as ?? $this->member));
    }

    private function move(int $task, int $column, ?User $as = null)
    {
        return $this->postJson("/api/projects/{$this->pid}/tasks/$task/move", ['column_id' => $column], $this->h($as ?? $this->member));
    }

    private function doneColumn(): int
    {
        return BoardColumn::where('project_id', $this->pid)->where('is_done_column', true)->value('id');
    }

    public function test_dependency_blocks_finishing_until_prerequisite_is_done(): void
    {
        $a = $this->task('Rancang ERD');
        $b = $this->task('Buat migrasi');
        $this->dependOn($b, $a)->assertCreated()
            ->assertJsonPath('data.is_blocked', true)
            ->assertJsonPath('data.dependencies.0.id', $a);

        $this->move($b, $this->doneColumn())
            ->assertStatus(422)
            ->assertJsonPath('blocking_tasks.0.id', $a)
            ->assertJsonValidationErrors('column_id');

        // pindah ke kolom biasa tetap boleh
        $this->move($b, $this->cols[1])->assertOk();

        $this->move($a, $this->doneColumn())->assertOk();
        $this->getJson("/api/projects/{$this->pid}/tasks/$b/dependencies", $this->h($this->viewer))
            ->assertOk()->assertJsonPath('data.is_blocked', false);
        $this->move($b, $this->doneColumn())->assertOk();
    }

    public function test_dependency_rules(): void
    {
        $a = $this->task('A');
        $b = $this->task('B');
        $c = $this->task('C');
        $other = $this->postJson('/api/projects', ['name' => 'Lain'], $this->h($this->owner))->json('data.id');
        $foreign = $this->task('Asing', $other);

        $this->dependOn($a, $a)->assertStatus(422)->assertJsonValidationErrors('depends_on_task_id');
        $this->dependOn($a, $foreign)->assertStatus(422)->assertJsonValidationErrors('depends_on_task_id');
        $this->dependOn($a, 999999)->assertStatus(422)->assertJsonValidationErrors('depends_on_task_id');
        $this->postJson("/api/projects/{$this->pid}/tasks/$a/dependencies", [], $this->h($this->member))
            ->assertStatus(422)->assertJsonValidationErrors('depends_on_task_id');

        $this->dependOn($b, $a)->assertCreated();
        $this->dependOn($b, $a)->assertStatus(422);
        $this->dependOn($c, $b)->assertCreated();
        // A -> C menutup siklus C -> B -> A
        $this->dependOn($a, $c)->assertStatus(422)->assertJsonValidationErrors('depends_on_task_id');
    }

    public function test_roles_on_dependency_endpoints(): void
    {
        $a = $this->task('A');
        $b = $this->task('B');
        $url = "/api/projects/{$this->pid}/tasks/$b/dependencies";

        $this->dependOn($b, $a, $this->viewer)->assertForbidden();
        $this->dependOn($b, $a, $this->outsider)->assertForbidden();
        $this->dependOn($b, $a)->assertCreated();

        $this->getJson($url, $this->h($this->viewer))->assertOk();
        $this->getJson($url, $this->h($this->outsider))->assertForbidden();
        $this->deleteJson("$url/$a", [], $this->h($this->viewer))->assertForbidden();
        $this->deleteJson("$url/$a", [], $this->h($this->member))->assertNoContent();
        $this->deleteJson("$url/$a", [], $this->h($this->member))->assertNotFound();
        $this->move($b, $this->doneColumn())->assertOk();
    }

    public function test_deleted_prerequisite_no_longer_blocks(): void
    {
        $a = $this->task('A');
        $b = $this->task('B');
        $this->dependOn($b, $a)->assertCreated();

        $this->deleteJson("/api/projects/{$this->pid}/tasks/$a", [], $this->h($this->member))->assertNoContent();
        $this->move($b, $this->doneColumn())->assertOk();
    }

    public function test_dependency_changes_are_logged(): void
    {
        $a = $this->task('A');
        $b = $this->task('B');
        $this->dependOn($b, $a)->assertCreated();
        $this->deleteJson("/api/projects/{$this->pid}/tasks/$b/dependencies/$a", [], $this->h($this->member))->assertNoContent();

        $this->assertSame(['dependency_added', 'dependency_removed'],
            ActivityLog::where('project_id', $this->pid)->where('subject_id', $b)->where('action', 'like', 'dependency_%')->orderBy('id')->pluck('action')->all());
    }
}

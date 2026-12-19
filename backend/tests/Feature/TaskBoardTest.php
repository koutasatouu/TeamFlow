<?php

namespace Tests\Feature;

use App\Models\BoardColumn;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskBoardTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $viewer;
    private User $outsider;
    private int $pid;
    private array $cols;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->viewer = User::factory()->create();
        $this->outsider = User::factory()->create();
        $this->pid = $this->postJson('/api/projects', ['name' => 'P'], $this->h($this->owner))->json('data.id');
        ProjectMember::create(['project_id' => $this->pid, 'user_id' => $this->viewer->id, 'role' => 'viewer']);
        $this->cols = BoardColumn::where('project_id', $this->pid)->orderBy('position')->pluck('id')->all();
    }

    private function h(User $u): array
    {
        app('auth')->forgetGuards(); // satu instance app untuk banyak request di test

        return ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($u)];
    }

    private function task(array $over = []): int
    {
        return $this->postJson("/api/projects/{$this->pid}/tasks",
            array_merge(['title' => 'Task', 'column_id' => $this->cols[0]], $over), $this->h($this->owner))
            ->assertCreated()->json('data.id');
    }

    public function test_task_crud_and_status_codes(): void
    {
        $id = $this->task(['weight' => 3, 'priority' => 'high']);

        $this->getJson("/api/projects/{$this->pid}/tasks/$id", $this->h($this->viewer))->assertOk()->assertJsonPath('data.weight', 3);
        $this->patchJson("/api/projects/{$this->pid}/tasks/$id", ['title' => 'Baru'], $this->h($this->owner))
            ->assertOk()->assertJsonPath('data.title', 'Baru');
        $this->deleteJson("/api/projects/{$this->pid}/tasks/$id", [], $this->h($this->owner))->assertNoContent();
        $this->getJson("/api/projects/{$this->pid}/tasks/$id", $this->h($this->owner))->assertNotFound();
    }

    public function test_task_validation_422(): void
    {
        $url = "/api/projects/{$this->pid}/tasks";
        $this->postJson($url, [], $this->h($this->owner))->assertStatus(422)->assertJsonValidationErrors(['title', 'column_id']);
        $this->postJson($url, ['title' => 'x', 'column_id' => $this->cols[0], 'weight' => 9, 'priority' => 'asap'], $this->h($this->owner))
            ->assertStatus(422)->assertJsonValidationErrors(['weight', 'priority']);
    }

    public function test_column_from_other_project_is_rejected(): void
    {
        $other = $this->postJson('/api/projects', ['name' => 'Lain'], $this->h($this->owner))->json('data.id');
        $foreign = BoardColumn::where('project_id', $other)->value('id');
        $this->postJson("/api/projects/{$this->pid}/tasks", ['title' => 'x', 'column_id' => $foreign], $this->h($this->owner))
            ->assertStatus(422)->assertJsonValidationErrors('column_id');
    }

    public function test_viewer_cannot_write_and_outsider_cannot_read(): void
    {
        $id = $this->task();
        $url = "/api/projects/{$this->pid}/tasks";
        $this->postJson($url, ['title' => 'x', 'column_id' => $this->cols[0]], $this->h($this->viewer))->assertForbidden();
        $this->patchJson("$url/$id", ['title' => 'x'], $this->h($this->viewer))->assertForbidden();
        $this->deleteJson("$url/$id", [], $this->h($this->viewer))->assertForbidden();
        $this->postJson("$url/$id/move", ['column_id' => $this->cols[1]], $this->h($this->viewer))->assertForbidden();
        $this->getJson($url, $this->h($this->outsider))->assertForbidden();
        app('auth')->forgetGuards();
        $this->getJson($url)->assertStatus(401);
    }

    public function test_move_to_done_column_sets_completion_and_moving_back_clears_it(): void
    {
        $id = $this->task();
        $url = "/api/projects/{$this->pid}/tasks/$id/move";

        $this->postJson($url, ['column_id' => $this->cols[2]], $this->h($this->owner))->assertOk()
            ->assertJsonPath('data.completed_by', $this->owner->id);
        $this->assertNotNull(Task::find($id)->completed_at);

        $this->postJson($url, ['column_id' => $this->cols[1]], $this->h($this->owner))->assertOk();
        $t = Task::find($id);
        $this->assertNull($t->completed_at);
        $this->assertNotNull($t->started_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'moved', 'subject_id' => $id]);
    }

    public function test_move_reorders_positions(): void
    {
        $a = $this->task(['title' => 'A']);
        $b = $this->task(['title' => 'B']);
        $c = $this->task(['title' => 'C']);
        $url = "/api/projects/{$this->pid}/tasks/$c/move";

        $this->postJson($url, ['column_id' => $this->cols[0], 'position' => 0], $this->h($this->owner))->assertOk();
        $order = Task::where('column_id', $this->cols[0])->orderBy('position')->pluck('id')->all();
        $this->assertSame([$c, $a, $b], $order);
    }

    public function test_move_to_missing_task_is_404_and_bad_column_is_422(): void
    {
        $id = $this->task();
        $this->postJson("/api/projects/{$this->pid}/tasks/9999/move", ['column_id' => $this->cols[1]], $this->h($this->owner))->assertNotFound();
        $this->postJson("/api/projects/{$this->pid}/tasks/$id/move", ['column_id' => 99999], $this->h($this->owner))->assertStatus(422);
    }

    public function test_task_list_filters_and_search_is_safe(): void
    {
        $this->task(['title' => 'Login page', 'priority' => 'high']);
        $this->task(['title' => 'Docs', 'priority' => 'low']);
        $url = "/api/projects/{$this->pid}/tasks";

        $this->getJson("$url?priority=high", $this->h($this->viewer))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$url?q=Log", $this->h($this->viewer))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($url.'?q='.urlencode("' OR 1=1 --"), $this->h($this->viewer))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("$url?priority=zzz", $this->h($this->viewer))->assertStatus(422);
    }

    public function test_column_management_owner_only_and_delete_with_tasks_is_409(): void
    {
        $url = "/api/projects/{$this->pid}/columns";
        $this->getJson($url, $this->h($this->viewer))->assertOk()->assertJsonCount(3, 'data');
        $this->postJson($url, ['name' => 'Review'], $this->h($this->viewer))->assertForbidden();

        $new = $this->postJson($url, ['name' => 'Review'], $this->h($this->owner))->assertCreated()->json('data.id');
        $this->postJson($url, [], $this->h($this->owner))->assertStatus(422);
        $this->patchJson("$url/$new", ['name' => 'QA'], $this->h($this->owner))->assertOk();

        $this->task();
        $this->deleteJson("$url/{$this->cols[0]}", [], $this->h($this->owner))->assertStatus(409);
        $this->deleteJson("$url/$new", [], $this->h($this->owner))->assertNoContent();
        $this->deleteJson("$url/$new", [], $this->h($this->owner))->assertNotFound();
    }
}

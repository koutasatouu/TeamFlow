<?php

namespace Tests\Feature;

use App\Models\BoardColumn;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentActivityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $member;
    private User $viewer;
    private int $pid;
    private int $tid;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->viewer = User::factory()->create();
        $this->pid = $this->postJson('/api/projects', ['name' => 'P'], $this->h($this->owner))->json('data.id');
        ProjectMember::create(['project_id' => $this->pid, 'user_id' => $this->member->id, 'role' => 'member']);
        ProjectMember::create(['project_id' => $this->pid, 'user_id' => $this->viewer->id, 'role' => 'viewer']);
        $col = BoardColumn::where('project_id', $this->pid)->value('id');
        $this->tid = $this->postJson("/api/projects/{$this->pid}/tasks", ['title' => 'T', 'column_id' => $col], $this->h($this->owner))->json('data.id');
    }

    private function h(User $u): array
    {
        app('auth')->forgetGuards(); // satu instance app untuk banyak request di test

        return ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($u)];
    }

    private function url(string $s = ''): string
    {
        return "/api/projects/{$this->pid}$s";
    }

    public function test_comment_crud_and_permissions(): void
    {
        $cid = $this->postJson($this->url("/tasks/{$this->tid}/comments"), ['body' => 'Halo'], $this->h($this->member))
            ->assertCreated()->assertJsonPath('data.author.name', $this->member->name)->json('data.id');

        $this->getJson($this->url("/tasks/{$this->tid}/comments"), $this->h($this->viewer))->assertOk()->assertJsonCount(1, 'data');
        $this->postJson($this->url("/tasks/{$this->tid}/comments"), ['body' => 'x'], $this->h($this->viewer))->assertForbidden();

        // hanya penulis yang boleh mengubah
        $this->patchJson($this->url("/comments/$cid"), ['body' => 'Edit'], $this->h($this->owner))->assertForbidden();
        $this->patchJson($this->url("/comments/$cid"), ['body' => 'Edit'], $this->h($this->member))
            ->assertOk()->assertJsonPath('data.body', 'Edit');
        $this->assertNotNull(\App\Models\Comment::find($cid)->edited_at);

        // owner boleh menghapus komentar orang lain; viewer tidak
        $this->deleteJson($this->url("/comments/$cid"), [], $this->h($this->viewer))->assertForbidden();
        $this->deleteJson($this->url("/comments/$cid"), [], $this->h($this->owner))->assertNoContent();
        $this->deleteJson($this->url("/comments/$cid"), [], $this->h($this->owner))->assertNotFound();
    }

    public function test_comment_validation_and_replies(): void
    {
        $base = $this->url("/tasks/{$this->tid}/comments");
        $this->postJson($base, [], $this->h($this->member))->assertStatus(422)->assertJsonValidationErrors('body');
        $this->postJson($base, ['body' => str_repeat('a', 5001)], $this->h($this->member))->assertStatus(422);

        $root = $this->postJson($base, ['body' => 'Induk'], $this->h($this->member))->json('data.id');
        $this->postJson($base, ['body' => 'Balasan', 'parent_id' => $root], $this->h($this->owner))
            ->assertCreated()->assertJsonPath('data.parent_id', $root);
        $this->postJson($base, ['body' => 'Salah', 'parent_id' => 9999], $this->h($this->owner))
            ->assertStatus(422)->assertJsonValidationErrors('parent_id');
        $this->postJson($this->url('/tasks/9999/comments'), ['body' => 'x'], $this->h($this->owner))->assertNotFound();
    }

    public function test_activity_log_lists_actions_with_filters(): void
    {
        $this->postJson($this->url("/tasks/{$this->tid}/comments"), ['body' => 'Halo'], $this->h($this->member))->assertCreated();

        $all = $this->getJson($this->url('/activity'), $this->h($this->viewer))->assertOk();
        $this->assertGreaterThanOrEqual(3, $all->json('total')); // project, task, komentar

        $this->getJson($this->url('/activity?subject_type=comment'), $this->h($this->viewer))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.action', 'created');
        $this->getJson($this->url('/activity?subject_type=hacker'), $this->h($this->viewer))->assertStatus(422);

        $outsider = User::factory()->create();
        $this->getJson($this->url('/activity'), $this->h($outsider))->assertForbidden();
    }
}

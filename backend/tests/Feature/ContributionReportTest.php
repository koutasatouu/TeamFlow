<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use App\Services\JwtService;
use Tests\TestCase;

class ContributionReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $mira;

    private User $nanda;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['name' => 'Owner']);
        $this->mira = User::factory()->create(['name' => 'Mira']);
        $this->nanda = User::factory()->create(['name' => 'Nanda']);
        $this->viewer = User::factory()->create(['name' => 'Viewer']);

        $id = $this->as($this->owner, 'post', '/api/projects', ['name' => 'Laporan'])->json('data.id');
        $this->project = Project::findOrFail($id);

        foreach ([[$this->mira, 'member'], [$this->nanda, 'member'], [$this->viewer, 'viewer']] as [$user, $role]) {
            $this->as($this->owner, 'post', "/api/projects/$id/members", ['email' => $user->email, 'role' => $role])->assertCreated();
        }
    }

    private function as(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->json($method, $uri, $data, ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($user)]);
    }

    private function task(array $attributes, array $assignees = []): Task
    {
        $task = Task::unguarded(fn () => Task::create($attributes + [
            'project_id' => $this->project->id,
            'column_id' => $this->project->columns()->value('id'),
            'created_by' => $this->owner->id,
            'title' => 'Tugas',
        ]));
        $task->assignees()->attach($assignees);

        return $task;
    }

    private function report(string $query = '', ?User $user = null): TestResponse
    {
        return $this->as($user ?? $this->viewer, 'get', "/api/projects/{$this->project->id}/contributions$query");
    }

    private function seedScenario(): void
    {
        // Mira alone, on time.
        $this->task(['weight' => 4, 'due_date' => '2026-12-10', 'completed_at' => '2026-12-09 15:00:00', 'completed_by' => $this->mira->id], [$this->mira->id]);
        // Mira and Nanda together, late: 3 points split in half.
        $this->task(['weight' => 3, 'due_date' => '2026-12-10', 'completed_at' => '2026-12-12 09:00:00', 'completed_by' => $this->nanda->id], [$this->mira->id, $this->nanda->id]);
        // Nobody assigned, so it counts for whoever finished it. No due date.
        $this->task(['weight' => 2, 'completed_at' => '2026-12-05 10:00:00', 'completed_by' => $this->owner->id]);
        // Finished on the due date itself counts as on time.
        $this->task(['weight' => 1, 'due_date' => '2026-12-20', 'completed_at' => '2026-12-20 23:30:00', 'completed_by' => $this->nanda->id], [$this->nanda->id]);
        // Not finished and past due.
        $this->task(['weight' => 5, 'due_date' => now()->subDays(2)->toDateString(), 'started_at' => now()], [$this->nanda->id]);
        // Deleted tasks never count.
        $this->task(['weight' => 5, 'completed_at' => '2026-12-09 10:00:00', 'completed_by' => $this->mira->id], [$this->mira->id])->delete();

        $taskId = Task::value('id');
        Comment::unguarded(fn () => Comment::create(['task_id' => $taskId, 'user_id' => $this->mira->id, 'body' => 'Satu']));
        Comment::unguarded(fn () => Comment::create(['task_id' => $taskId, 'user_id' => $this->mira->id, 'body' => 'Dua']));
        Comment::unguarded(fn () => Comment::create(['task_id' => $taskId, 'user_id' => $this->mira->id, 'body' => 'Dihapus']))->delete();
        Comment::unguarded(fn () => Comment::create(['task_id' => $taskId, 'user_id' => $this->nanda->id, 'body' => 'Tiga']));
    }

    private function member(TestResponse $response, User $user): array
    {
        return collect($response->json('data.members'))->firstWhere('user.id', $user->id);
    }

    public function test_numbers_per_member(): void
    {
        $this->seedScenario();
        $response = $this->report()->assertOk();

        $mira = $this->member($response, $this->mira);
        $this->assertSame(2, $mira['tasks_completed']);
        $this->assertEquals(5.5, $mira['weight_completed']);
        $this->assertEquals(55.0, $mira['weight_share_percent']);
        $this->assertSame(1, $mira['on_time']);
        $this->assertSame(1, $mira['late']);
        $this->assertEquals(50.0, $mira['on_time_rate_percent']);
        $this->assertSame(2, $mira['comments']);

        $nanda = $this->member($response, $this->nanda);
        $this->assertSame(2, $nanda['tasks_completed']);
        $this->assertEquals(2.5, $nanda['weight_completed']);
        $this->assertEquals(25.0, $nanda['weight_share_percent']);
        $this->assertSame(1, $nanda['on_time']);
        $this->assertSame(1, $nanda['late']);
        $this->assertSame(1, $nanda['comments']);

        $owner = $this->member($response, $this->owner);
        $this->assertSame(1, $owner['tasks_completed']);
        $this->assertEquals(2, $owner['weight_completed']);
        $this->assertSame(1, $owner['without_due_date']);
        $this->assertNull($owner['on_time_rate_percent']);

        $viewer = $this->member($response, $this->viewer);
        $this->assertSame(0, $viewer['tasks_completed']);
        $this->assertEquals(0, $viewer['weight_share_percent']);
        $this->assertNull($viewer['on_time_rate_percent']);

        // Sorted by weight, and the shares add up to 100%.
        $this->assertSame(['Mira', 'Nanda', 'Owner', 'Viewer'], collect($response->json('data.members'))->pluck('user.name')->all());
        $this->assertEqualsWithDelta(100, collect($response->json('data.members'))->sum('weight_share_percent'), 0.2);
    }

    public function test_activity_counts_match_the_log(): void
    {
        $this->as($this->mira, 'post', "/api/projects/{$this->project->id}/tasks", [
            'title' => 'Dari API', 'column_id' => $this->project->columns()->value('id'),
        ])->assertCreated();

        $response = $this->report();

        $this->assertSame(1, $this->member($response, $this->mira)['activities']);
        $this->assertSame(
            ActivityLog::where('project_id', $this->project->id)->where('user_id', $this->owner->id)->count(),
            $this->member($response, $this->owner)['activities'],
        );
    }

    public function test_project_summary(): void
    {
        $this->seedScenario();

        $this->report()->assertJsonPath('data.summary', [
            'total_tasks' => 5,
            'completed_tasks' => 4,
            'in_progress_tasks' => 1,
            'overdue_tasks' => 1,
            'completion_rate_percent' => 80,
            'total_weight' => 15,
            'completed_weight' => 10,
            'completed_in_period' => 4,
            'credited_weight_in_period' => 10,
        ]);
    }

    public function test_period_filter(): void
    {
        $this->seedScenario();

        $response = $this->report('?from=2026-12-11&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.period', ['from' => '2026-12-11', 'to' => '2026-12-31'])
            ->assertJsonPath('data.summary.completed_in_period', 2);

        $mira = $this->member($response, $this->mira);
        $this->assertSame(1, $mira['tasks_completed']);
        $this->assertEquals(1.5, $mira['weight_completed']);
        $this->assertEquals(37.5, $mira['weight_share_percent']);

        $nanda = $this->member($response, $this->nanda);
        $this->assertSame(2, $nanda['tasks_completed']);
        $this->assertEquals(2.5, $nanda['weight_completed']);

        $this->assertSame(0, $this->member($response, $this->owner)['tasks_completed']);

        $this->report('?from=2026-12-20&to=2026-12-01')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->report('?from=kemarin')->assertUnprocessable()->assertJsonValidationErrors('from');
    }

    public function test_empty_project(): void
    {
        $this->report()
            ->assertOk()
            ->assertJsonPath('data.summary.total_tasks', 0)
            ->assertJsonPath('data.summary.completion_rate_percent', 0)
            ->assertJsonCount(4, 'data.members');
    }

    public function test_access_rules(): void
    {
        $this->report(user: $this->viewer)->assertOk();
        $this->report(user: $this->mira)->assertOk();

        $this->report(user: User::factory()->create())->assertForbidden();
    }

    public function test_finishing_through_the_api_is_credited(): void
    {
        $first = $this->project->columns()->value('id');
        $id = $this->as($this->mira, 'post', "/api/projects/{$this->project->id}/tasks", [
            'title' => 'Lewat API', 'weight' => 3, 'column_id' => $first,
        ])->assertCreated()->json('data.id');
        $done = $this->project->columns()->where('is_done_column', true)->value('id');

        $this->as($this->mira, 'post', "/api/projects/{$this->project->id}/tasks/$id/move", ['column_id' => $done])->assertOk();

        // tanpa assignee, kredit jatuh ke yang menyelesaikan
        $mira = $this->member($this->report(), $this->mira);
        $this->assertSame(1, $mira['tasks_completed']);
        $this->assertEquals(100, $mira['weight_share_percent']);
    }
}

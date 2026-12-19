<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private function h(User $u): array
    {
        app('auth')->forgetGuards(); // satu instance app untuk banyak request di test

        return ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($u)];
    }

    private function make(User $owner, array $over = []): int
    {
        return $this->postJson('/api/projects', array_merge(['name' => 'Proyek A'], $over), $this->h($owner))
            ->assertCreated()->json('data.id');
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/projects')->assertStatus(401);
        $this->postJson('/api/projects', ['name' => 'x'])->assertStatus(401);
    }

    public function test_create_makes_owner_membership_and_default_columns(): void
    {
        $u = User::factory()->create();
        $id = $this->make($u);

        $this->assertDatabaseHas('project_members', ['project_id' => $id, 'user_id' => $u->id, 'role' => 'owner']);
        $this->assertDatabaseCount('board_columns', 3);
        $this->assertDatabaseHas('board_columns', ['project_id' => $id, 'name' => 'Done', 'is_done_column' => true]);
        $this->assertDatabaseHas('activity_logs', ['project_id' => $id, 'action' => 'created']);
    }

    public function test_create_validation_422(): void
    {
        $u = User::factory()->create();
        $this->postJson('/api/projects', [], $this->h($u))->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/projects', ['name' => 'x', 'start_date' => '2026-05-10', 'deadline' => '2026-05-01'], $this->h($u))
            ->assertStatus(422)->assertJsonValidationErrors('deadline');
    }

    public function test_list_only_shows_own_projects(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->make($a);
        $this->make($b, ['name' => 'Milik B']);

        $this->getJson('/api/projects', $this->h($a))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.my_role', 'owner');
    }

    public function test_non_member_gets_403_and_unknown_gets_404(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $id = $this->make($a);

        $this->getJson("/api/projects/$id", $this->h($b))->assertForbidden();
        $this->getJson('/api/projects/9999', $this->h($a))->assertNotFound();
    }

    public function test_update_and_delete_are_owner_only(): void
    {
        $o = User::factory()->create();
        $m = User::factory()->create();
        $id = $this->make($o);
        $this->postJson("/api/projects/$id/members", ['email' => $m->email, 'role' => 'member'], $this->h($o))->assertCreated();

        $this->patchJson("/api/projects/$id", ['name' => 'Baru'], $this->h($m))->assertForbidden();
        $this->deleteJson("/api/projects/$id", [], $this->h($m))->assertForbidden();

        $this->patchJson("/api/projects/$id", ['name' => 'Baru'], $this->h($o))->assertOk()->assertJsonPath('data.name', 'Baru');
        $this->patchJson("/api/projects/$id", ['status' => 'bukan'], $this->h($o))->assertStatus(422);
        $this->deleteJson("/api/projects/$id", [], $this->h($o))->assertNoContent();
        $this->getJson("/api/projects/$id", $this->h($o))->assertNotFound();
    }

    public function test_member_management(): void
    {
        $o = User::factory()->create();
        $m = User::factory()->create();
        $id = $this->make($o);

        $this->postJson("/api/projects/$id/members", ['email' => 'tidakada@example.com', 'role' => 'member'], $this->h($o))->assertNotFound();
        $this->postJson("/api/projects/$id/members", ['email' => $m->email, 'role' => 'owner'], $this->h($o))->assertStatus(422);
        $this->postJson("/api/projects/$id/members", ['email' => $m->email, 'role' => 'viewer'], $this->h($o))->assertCreated();
        $this->postJson("/api/projects/$id/members", ['email' => $m->email, 'role' => 'viewer'], $this->h($o))->assertStatus(409);

        $this->patchJson("/api/projects/$id/members/{$m->id}", ['role' => 'member'], $this->h($o))->assertOk();
        $this->patchJson("/api/projects/$id/members/{$o->id}", ['role' => 'member'], $this->h($o))->assertStatus(409);
        $this->getJson("/api/projects/$id/members", $this->h($m))->assertOk()->assertJsonCount(2, 'data');

        $this->deleteJson("/api/projects/$id/members/{$o->id}", [], $this->h($o))->assertStatus(409);
        $this->deleteJson("/api/projects/$id/members/{$m->id}", [], $this->h($m))->assertNoContent();
        $this->getJson("/api/projects/$id", $this->h($m))->assertForbidden();
    }
}

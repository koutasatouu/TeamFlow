<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProjectRoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware(['api', 'auth:api', 'project.role:viewer'])->get('/api/_t/{project}/v', fn () => ['ok' => 1]);
        Route::middleware(['api', 'auth:api', 'project.role:member'])->get('/api/_t/{project}/m', fn () => ['ok' => 1]);
        Route::middleware(['api', 'auth:api', 'project.role:owner'])->get('/api/_t/{project}/o', fn () => ['ok' => 1]);
    }

    private function as(User $u): array
    {
        app('auth')->forgetGuards(); // test memakai satu instance app untuk banyak request

        return ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($u)];
    }

    private function project(User $owner): Project
    {
        $p = new Project(['name' => 'P']);
        $p->owner_id = $owner->id;
        $p->save();
        ProjectMember::create(['project_id' => $p->id, 'user_id' => $owner->id, 'role' => 'owner']);

        return $p;
    }

    public function test_role_hierarchy_is_enforced(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $p = $this->project($owner);
        ProjectMember::create(['project_id' => $p->id, 'user_id' => $viewer->id, 'role' => 'viewer']);
        ProjectMember::create(['project_id' => $p->id, 'user_id' => $member->id, 'role' => 'member']);

        $this->getJson("/api/_t/{$p->id}/v", $this->as($viewer))->assertOk();
        $this->getJson("/api/_t/{$p->id}/m", $this->as($viewer))->assertForbidden();
        $this->getJson("/api/_t/{$p->id}/m", $this->as($member))->assertOk();
        $this->getJson("/api/_t/{$p->id}/o", $this->as($member))->assertForbidden();
        $this->getJson("/api/_t/{$p->id}/o", $this->as($owner))->assertOk();
        $this->getJson("/api/_t/{$p->id}/v", $this->as($outsider))->assertForbidden();
    }

    public function test_unauthenticated_is_401_and_missing_project_is_404(): void
    {
        $u = User::factory()->create();
        $this->getJson('/api/_t/1/v')->assertStatus(401);
        $this->getJson('/api/_t/999/v', $this->as($u))->assertStatus(404);
    }
}

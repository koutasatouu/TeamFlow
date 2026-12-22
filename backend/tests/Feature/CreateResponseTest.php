<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Respons 201 harus memuat field bawaan database seperti respons GET. */
class CreateResponseTest extends TestCase
{
    use RefreshDatabase;

    private function h(User $u): array
    {
        app('auth')->forgetGuards();

        return ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($u)];
    }

    public function test_create_project_response_includes_default_status(): void
    {
        $u = User::factory()->create();
        $res = $this->postJson('/api/projects', ['name' => 'Tanpa status'], $this->h($u))
            ->assertCreated()
            ->assertJsonPath('data.status', 'active');

        $id = $res->json('data.id');
        $detail = $this->getJson("/api/projects/$id", $this->h($u))->assertOk();
        $this->assertSame($detail->json('data.status'), $res->json('data.status'));
    }

    public function test_create_column_response_includes_default_is_done_column(): void
    {
        $u = User::factory()->create();
        $pid = $this->postJson('/api/projects', ['name' => 'P'], $this->h($u))->json('data.id');

        $res = $this->postJson("/api/projects/$pid/columns", ['name' => 'Review'], $this->h($u))
            ->assertCreated()
            ->assertJsonPath('data.is_done_column', false);

        $listed = collect($this->getJson("/api/projects/$pid/columns", $this->h($u))->json('data'))
            ->firstWhere('id', $res->json('data.id'));
        $this->assertSame($listed['is_done_column'], $res->json('data.is_done_column'));
    }
}

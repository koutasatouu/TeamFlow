<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAndDateTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(array $data): int
    {
        $user = User::factory()->create();
        $this->withToken(app(JwtService::class)->issueAccessToken($user));

        return $this->postJson('/api/projects', ['name' => 'Uji', ...$data])->assertCreated()->json('data.id');
    }

    public function test_task_search_ignores_letter_case(): void
    {
        $id = $this->createProject([]);
        $column = $this->getJson("/api/projects/{$id}/columns")->json('data.0.id');
        $this->postJson("/api/projects/{$id}/tasks", ['title' => 'Halaman Login', 'column_id' => $column])->assertCreated();

        $this->getJson("/api/projects/{$id}/tasks?q=hALAMAN")->assertOk()->assertJsonPath('total', 1);
    }

    public function test_patching_one_date_cannot_put_deadline_before_start(): void
    {
        $id = $this->createProject(['start_date' => '2026-12-10', 'deadline' => '2026-12-20']);

        $this->patchJson("/api/projects/{$id}", ['deadline' => '2026-12-09'])->assertJsonValidationErrors('deadline');
        $this->patchJson("/api/projects/{$id}", ['start_date' => '2026-12-21'])->assertJsonValidationErrors('deadline');
        $this->patchJson("/api/projects/{$id}", ['deadline' => '2026-12-25'])->assertOk();
        $this->patchJson("/api/projects/{$id}", ['start_date' => null])->assertOk();
    }
}

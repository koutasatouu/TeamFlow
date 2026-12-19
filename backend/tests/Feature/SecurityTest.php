<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function h(User $u): array
    {
        app('auth')->forgetGuards(); // satu instance app untuk banyak request di test

        return ['Authorization' => 'Bearer '.app(JwtService::class)->issueAccessToken($u)];
    }

    public function test_cors_allows_only_frontend_origin(): void
    {
        config(['cors.allowed_origins' => ['http://localhost:5173']]);

        $ok = $this->call('OPTIONS', '/api/auth/login', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:5173',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);
        $this->assertSame('http://localhost:5173', $ok->headers->get('Access-Control-Allow-Origin'));

        $bad = $this->call('OPTIONS', '/api/auth/login', [], [], [], [
            'HTTP_ORIGIN' => 'https://jahat.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);
        $this->assertNotSame('https://jahat.example', $bad->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $bad->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_register_email_is_case_insensitive_unique(): void
    {
        $body = ['name' => 'A', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
        $this->postJson('/api/auth/register', $body + ['email' => 'Raka@Example.com'])->assertCreated();
        $this->postJson('/api/auth/register', $body + ['email' => 'raka@example.com'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_wrong_types_are_rejected_not_crashed(): void
    {
        $u = User::factory()->create();
        $this->postJson('/api/projects', ['name' => ['a']], $this->h($u))->assertStatus(422);
        $this->postJson('/api/projects', ['name' => str_repeat('a', 151)], $this->h($u))->assertStatus(422);
        $this->postJson('/api/auth/login', ['email' => ['x'], 'password' => 'p'])->assertStatus(422);
        $this->postJson('/api/auth/register', ['name' => 'A', 'email' => 'a@b.co', 'password' => str_repeat('a1', 40), 'password_confirmation' => str_repeat('a1', 40)])
            ->assertStatus(422);
    }

    public function test_mass_assignment_cannot_set_owner_or_ids(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $id = $this->postJson('/api/projects', ['name' => 'P', 'owner_id' => $other->id, 'id' => 999], $this->h($u))
            ->assertCreated()->json('data.id');

        $this->assertNotSame(999, $id);
        $this->assertDatabaseHas('projects', ['id' => $id, 'owner_id' => $u->id]);

        $r = $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'is_active' => false, 'token_version' => 99])->assertCreated();
        $this->assertDatabaseHas('users', ['email' => 'x@example.com', 'is_active' => true, 'token_version' => 0]);
        $r->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.token_version');
    }

    public function test_unknown_route_and_wrong_method_return_json(): void
    {
        $this->getJson('/api/tidak-ada')->assertNotFound()->assertJsonStructure(['message']);
        $this->putJson('/api/auth/login')->assertStatus(405)->assertJsonStructure(['message']);
    }

    public function test_inactive_user_token_is_rejected(): void
    {
        $u = User::factory()->create();
        $headers = $this->h($u);
        $u->forceFill(['is_active' => false])->save();
        app('auth')->forgetGuards();
        $this->getJson('/api/auth/me', $headers)->assertStatus(401);
    }

    public function test_soft_deleted_user_token_is_rejected(): void
    {
        $u = User::factory()->create();
        $headers = $this->h($u);
        $u->delete();
        app('auth')->forgetGuards();
        $this->getJson('/api/auth/me', $headers)->assertStatus(401);
    }
}

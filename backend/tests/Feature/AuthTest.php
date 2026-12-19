<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\JwtService;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $over = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/auth/register', array_merge([
            'name' => 'Raka', 'email' => 'raka@example.com',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ], $over));
    }

    public function test_register_returns_201_with_tokens_and_hides_password(): void
    {
        $this->register()->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'access_token', 'refresh_token'])
            ->assertJsonMissingPath('user.password');
    }

    public function test_register_validates_input_with_422(): void
    {
        $this->register(['email' => 'bukan-email', 'password' => '123'])->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_register_duplicate_email_is_422(): void
    {
        $this->register()->assertCreated();
        $this->register()->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_login_success_and_wrong_password(): void
    {
        $this->register();
        $this->postJson('/api/auth/login', ['email' => 'raka@example.com', 'password' => 'rahasia123'])
            ->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);
        $this->postJson('/api/auth/login', ['email' => 'raka@example.com', 'password' => 'salah'])
            ->assertStatus(401);
        $this->postJson('/api/auth/login', ['email' => 'raka@example.com'])->assertStatus(422);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'salah'])->assertStatus(401);
        }
        $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_private_endpoint_requires_valid_token(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
        $this->getJson('/api/auth/me', ['Authorization' => 'Bearer sampah'])->assertStatus(401);

        $token = $this->register()->json('access_token');
        $this->getJson('/api/auth/me', ['Authorization' => "Bearer $token"])
            ->assertOk()->assertJsonPath('user.email', 'raka@example.com');
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = JWT::encode(['sub' => (string) $user->id, 'ver' => 0, 'iat' => time() - 100, 'exp' => time() - 10],
            config('jwt.secret'), 'HS256');
        $this->getJson('/api/auth/me', ['Authorization' => "Bearer $token"])->assertStatus(401);
    }

    public function test_token_signed_with_other_key_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = JWT::encode(['sub' => (string) $user->id, 'ver' => 0, 'exp' => time() + 600],
            str_repeat('k', 40), 'HS256');
        $this->getJson('/api/auth/me', ['Authorization' => "Bearer $token"])->assertStatus(401);
    }

    public function test_logout_invalidates_old_access_and_refresh_tokens(): void
    {
        $r = $this->register()->json();
        $h = ['Authorization' => 'Bearer '.$r['access_token']];

        $this->postJson('/api/auth/logout', [], $h)->assertOk();
        app('auth')->forgetGuards(); // test memakai satu instance app untuk banyak request
        $this->getJson('/api/auth/me', $h)->assertStatus(401);
        $this->postJson('/api/auth/refresh', ['refresh_token' => $r['refresh_token']])->assertStatus(401);
    }

    public function test_refresh_rotates_token_and_reuse_is_rejected(): void
    {
        $r = $this->register()->json();

        $new = $this->postJson('/api/auth/refresh', ['refresh_token' => $r['refresh_token']])
            ->assertOk()->json();
        $this->assertNotSame($r['refresh_token'], $new['refresh_token']);

        // Pemakaian ulang token lama ditolak dan mencabut seluruh sesi.
        $this->postJson('/api/auth/refresh', ['refresh_token' => $r['refresh_token']])->assertStatus(401);
        $this->postJson('/api/auth/refresh', ['refresh_token' => $new['refresh_token']])->assertStatus(401);
    }

    public function test_refresh_token_is_stored_only_as_hash(): void
    {
        $r = $this->register()->json();
        $this->assertDatabaseMissing('refresh_tokens', ['token_hash' => $r['refresh_token']]);
        $this->assertDatabaseHas('refresh_tokens', ['token_hash' => JwtService::hash($r['refresh_token'])]);
    }
}

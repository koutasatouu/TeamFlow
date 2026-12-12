<?php

namespace Tests\Feature;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/auth/register', array_merge([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $overrides));
    }

    private function login(string $email = 'budi@example.com', string $password = 'rahasia123'): TestResponse
    {
        return $this->postJson('/api/auth/login', compact('email', 'password'));
    }

    private function bearer(string $token): array
    {
        // Each request must read its own token, not the user cached by the guard.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => "Bearer $token"];
    }

    public function test_register_returns_user_and_tokens(): void
    {
        $response = $this->register()
            ->assertCreated()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email', 'is_active'],
                'access_token', 'token_type', 'expires_in', 'refresh_token', 'refresh_expires_in',
            ])
            ->assertJsonMissingPath('user.password')
            ->assertJsonPath('token_type', 'bearer');

        $this->assertDatabaseHas('users', ['email' => 'budi@example.com']);

        // Only the hash of the refresh token is stored.
        $this->assertDatabaseMissing('refresh_tokens', ['token_hash' => $response->json('refresh_token')]);
        $this->assertDatabaseHas('refresh_tokens', ['token_hash' => hash('sha256', $response->json('refresh_token'))]);
    }

    public function test_register_sanitizes_name_and_email(): void
    {
        $this->register(['name' => '  <b>Budi</b> Santoso ', 'email' => '  BUDI@Example.COM '])
            ->assertCreated()
            ->assertJsonPath('user.name', 'Budi Santoso')
            ->assertJsonPath('user.email', 'budi@example.com');
    }

    public function test_register_validates_input(): void
    {
        $this->register(['email' => 'bukan-email', 'password' => 'pendek', 'password_confirmation' => 'beda'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->register()->assertCreated();
        $this->register()->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_login_with_valid_and_invalid_credentials(): void
    {
        $this->register();

        $this->login()->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);
        $this->assertNotNull(User::first()->last_login_at);

        $this->login(password: 'salah12345')->assertUnauthorized();
        $this->login(email: 'tidakada@example.com')->assertUnauthorized();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $this->register();
        User::first()->forceFill(['is_active' => false])->save();

        $this->login()->assertForbidden();
    }

    public function test_me_requires_a_valid_token(): void
    {
        $token = $this->register()->json('access_token');

        $this->getJson('/api/auth/me', $this->bearer('bukan.token.valid'))->assertUnauthorized();
        $this->getJson('/api/auth/me', $this->bearer($token))
            ->assertOk()
            ->assertJsonPath('user.email', 'budi@example.com');
    }

    public function test_api_errors_are_json_without_accept_header(): void
    {
        $this->get('/api/auth/me')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_refresh_rotates_the_refresh_token(): void
    {
        $old = $this->register()->json('refresh_token');

        $new = $this->postJson('/api/auth/refresh', ['refresh_token' => $old])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'refresh_token'])
            ->json();

        $this->assertNotSame($old, $new['refresh_token']);
        $this->getJson('/api/auth/me', $this->bearer($new['access_token']))->assertOk();

        $this->postJson('/api/auth/refresh', ['refresh_token' => str_repeat('a', 64)])->assertUnauthorized();
        $this->postJson('/api/auth/refresh', [])->assertUnprocessable();
    }

    public function test_reusing_a_revoked_refresh_token_ends_all_sessions(): void
    {
        $old = $this->register()->json('refresh_token');
        $new = $this->postJson('/api/auth/refresh', ['refresh_token' => $old])->json();

        // Using the already-rotated token again looks like theft.
        $this->postJson('/api/auth/refresh', ['refresh_token' => $old])->assertUnauthorized();

        $this->postJson('/api/auth/refresh', ['refresh_token' => $new['refresh_token']])->assertUnauthorized();
        $this->getJson('/api/auth/me', $this->bearer($new['access_token']))->assertUnauthorized();
    }

    public function test_expired_refresh_token_is_rejected(): void
    {
        $refresh = $this->register()->json('refresh_token');
        RefreshToken::query()->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/api/auth/refresh', ['refresh_token' => $refresh])->assertUnauthorized();
    }

    public function test_logout_invalidates_access_and_refresh_token(): void
    {
        $pair = $this->register()->json();

        $this->postJson('/api/auth/logout', ['refresh_token' => $pair['refresh_token']], $this->bearer($pair['access_token']))
            ->assertOk();

        $this->getJson('/api/auth/me', $this->bearer($pair['access_token']))->assertUnauthorized();
        $this->postJson('/api/auth/refresh', ['refresh_token' => $pair['refresh_token']])->assertUnauthorized();
    }

    public function test_logout_all_ends_every_session(): void
    {
        $first = $this->register()->json();
        $second = $this->login()->json();

        $this->postJson('/api/auth/logout-all', [], $this->bearer($first['access_token']))->assertOk();

        $this->getJson('/api/auth/me', $this->bearer($second['access_token']))->assertUnauthorized();
        $this->postJson('/api/auth/refresh', ['refresh_token' => $second['refresh_token']])->assertUnauthorized();
        $this->assertSame(1, User::first()->token_version);
    }

    public function test_login_is_rate_limited(): void
    {
        $this->register();

        for ($i = 0; $i < 10; $i++) {
            $this->login(password: 'salah12345');
        }

        $this->login()->assertTooManyRequests();
    }
}

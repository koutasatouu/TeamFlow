<?php

namespace App\Services;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

/**
 * Issues short-lived JWT access tokens plus long-lived, rotating refresh tokens.
 * Only the SHA-256 hash of a refresh token is stored.
 */
class AuthTokenService
{
    public function issue(User $user, Request $request): array
    {
        $plain = Str::random(64);
        $refreshTtl = (int) config('jwt.refresh_ttl');

        $user->refreshTokens()->create([
            'token_hash' => $this->hash($plain),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'ip_address' => $request->ip(),
            'expires_at' => now()->addMinutes($refreshTtl),
        ]);

        return [
            'access_token' => $this->guard()->login($user),
            'token_type' => 'bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
            'refresh_token' => $plain,
            'refresh_expires_in' => $refreshTtl * 60,
        ];
    }

    /**
     * Swap a refresh token for a new token pair. A token that was already
     * revoked being used again points to theft, so every session of that
     * user is ended.
     */
    public function rotate(string $plain, Request $request): ?array
    {
        $token = RefreshToken::with('user')->where('token_hash', $this->hash($plain))->first();

        if (! $token || ! $token->user) {
            return null;
        }

        if ($token->revoked_at !== null) {
            $this->revokeAll($token->user);

            return null;
        }

        if (! $token->isUsable() || ! $token->user->is_active) {
            return null;
        }

        return DB::transaction(function () use ($token, $request) {
            $token->update(['revoked_at' => now()]);

            return $this->issue($token->user, $request);
        });
    }

    /**
     * Logout deletes the token instead of marking it revoked, so a stale
     * client that tries it later is not mistaken for a thief.
     */
    public function revoke(User $user, ?string $plain): void
    {
        if ($plain) {
            $user->refreshTokens()->where('token_hash', $this->hash($plain))->delete();
        }
    }

    /** Logout from every device: old access tokens fail the version check. */
    public function logoutEverywhere(User $user): void
    {
        $user->refreshTokens()->delete();
        $user->increment('token_version');
    }

    /** Suspected theft: keep the revoked rows so reuse stays detectable. */
    private function revokeAll(User $user): void
    {
        $user->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $user->increment('token_version');
    }

    private function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    private function guard(): JWTGuard
    {
        return auth('api');
    }
}

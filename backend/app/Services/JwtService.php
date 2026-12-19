<?php

namespace App\Services;

use App\Models\RefreshToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class JwtService
{
    private const ALGO = 'HS256';

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');
        if (strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET belum diisi atau kurang dari 32 karakter.');
        }

        return $secret;
    }

    public function issueAccessToken(User $user): string
    {
        $now = time();

        return JWT::encode([
            'iss' => config('jwt.issuer'),
            'sub' => (string) $user->id,
            'ver' => (int) $user->token_version,
            'jti' => (string) Str::uuid(),
            'iat' => $now,
            'exp' => $now + config('jwt.ttl_minutes') * 60,
        ], $this->secret(), self::ALGO);
    }

    /** @return array<string, mixed>|null null jika token tidak valid atau kedaluwarsa */
    public function decode(string $token): ?array
    {
        $key = new Key($this->secret(), self::ALGO); // gagal keras bila secret kosong

        try {
            return (array) JWT::decode($token, $key);
        } catch (Throwable) {
            return null;
        }
    }

    /** Membuat refresh token baru; mengembalikan nilai aslinya (hanya hash yang disimpan). */
    public function issueRefreshToken(User $user, Request $request): string
    {
        $plain = Str::random(64);

        RefreshToken::create([
            'user_id' => $user->id,
            'token_hash' => self::hash($plain),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'ip_address' => $request->ip(),
            'expires_at' => now()->addDays(config('jwt.refresh_ttl_days')),
        ]);

        return $plain;
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /** @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int} */
    public function tokenPair(User $user, Request $request): array
    {
        return [
            'access_token' => $this->issueAccessToken($user),
            'refresh_token' => $this->issueRefreshToken($user, $request),
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.ttl_minutes') * 60,
        ];
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\RefreshToken;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwt) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
        ]);

        return response()->json([
            'user' => $user,
            ...$this->jwt->tokenPair($user, $request),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', strtolower($request->validated('email')))->first();

        if (! $user || ! $user->is_active || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'user' => $user,
            ...$this->jwt->tokenPair($user, $request),
        ]);
    }

    public function refresh(RefreshRequest $request): JsonResponse
    {
        $stored = RefreshToken::where('token_hash', JwtService::hash($request->validated('refresh_token')))->first();

        if (! $stored) {
            return response()->json(['message' => 'Refresh token tidak valid.'], 401);
        }

        // Token yang sudah dicabut dipakai lagi = indikasi pencurian: cabut semua sesi.
        if ($stored->revoked_at !== null) {
            $this->revokeAll($stored->user);

            return response()->json(['message' => 'Refresh token tidak valid.'], 401);
        }

        $user = $stored->user;
        if ($stored->expires_at->isPast() || ! $user || ! $user->is_active) {
            return response()->json(['message' => 'Refresh token kedaluwarsa.'], 401);
        }

        $stored->forceFill(['revoked_at' => now()])->save();

        return response()->json($this->jwt->tokenPair($user, $request));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->revokeAll($request->user());

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()]);
    }

    /** Naikkan token_version (access token lama langsung gugur) dan cabut refresh token. */
    private function revokeAll(User $user): void
    {
        $user->increment('token_version');
        $user->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private AuthTokenService $tokens) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());
        $user->forceFill(['last_login_at' => now()])->save();

        return $this->tokenResponse($user, $this->tokens->issue($user, $request), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'This account has been deactivated.'], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return $this->tokenResponse($user, $this->tokens->issue($user, $request));
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $pair = $this->tokens->rotate($request->validated('refresh_token'), $request);

        if (! $pair) {
            return response()->json(['message' => 'Invalid or expired refresh token.'], 401);
        }

        return $this->tokenResponse(auth('api')->user(), $pair);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => new UserResource($request->user())]);
    }

    public function logout(RefreshTokenRequest $request): JsonResponse
    {
        $this->tokens->revoke($request->user(), $request->validated('refresh_token'));
        auth('api')->logout();

        return response()->json(['message' => 'Logged out.']);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $this->tokens->logoutEverywhere($request->user());
        auth('api')->logout();

        return response()->json(['message' => 'Logged out from all devices.']);
    }

    private function tokenResponse(User $user, array $pair, int $status = 200): JsonResponse
    {
        return response()->json(['user' => new UserResource($user)] + $pair, $status);
    }
}

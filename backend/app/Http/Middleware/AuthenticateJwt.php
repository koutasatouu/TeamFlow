<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires a valid JWT whose version matches the user's current token_version,
 * from an account that is still active.
 */
class AuthenticateJwt
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Always read the token of this request, never one cached earlier.
        $guard = auth('api')->setToken($token);
        $user = $guard->user();

        if (! $user
            || ! $user->is_active
            || (int) $guard->payload()->get('ver') !== (int) $user->token_version) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        auth()->shouldUse('api');

        return $next($request);
    }
}

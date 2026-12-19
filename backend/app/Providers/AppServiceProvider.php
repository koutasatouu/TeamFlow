<?php

namespace App\Providers;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(JwtService::class);
    }

    public function boot(): void
    {
        // Guard "jwt": user dibaca dari header Authorization: Bearer <token>.
        Auth::viaRequest('jwt', function (Request $request) {
            $token = $request->bearerToken();
            if (! $token) {
                return null;
            }

            $claims = app(JwtService::class)->decode($token);
            if (! $claims || ! isset($claims['sub'], $claims['ver'])) {
                return null;
            }

            $user = User::find($claims['sub']);
            if (! $user || ! $user->is_active || $user->token_version !== (int) $claims['ver']) {
                return null;
            }

            return $user;
        });

        // Batas percobaan login: 5 per menit per kombinasi email + IP.
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? strtolower($email) : '';

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}

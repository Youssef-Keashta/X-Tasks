<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', /** Limit attempts per normalized email and IP per SRS and API > API conventions. */ function (Request $request): Limit {
            $email = Str::lower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('api', /** Limit authenticated requests per user per SRS and API > API conventions. */ function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->user()->getAuthIdentifier());
        });

        Sanctum::authenticateAccessTokensUsing([self::class, 'tokenIsActive']);
    }

    /**
     * Reject tokens unused for 30 days while retaining Sanctum's standard validity checks.
     */
    public static function tokenIsActive(PersonalAccessToken $token, bool $isValid): bool
    {
        if (! $isValid) {
            return false;
        }

        return ($token->last_used_at ?? $token->created_at)?->gt(now()->subDays(30)) ?? false;
    }
}

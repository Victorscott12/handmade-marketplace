<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // The UI uses Bootstrap 5, so pagination uses the Bootstrap 5 template too
        Paginator::useBootstrapFive();

        // Brute-force protection: each email + IP may attempt sign-in 5 times per minute.
        // Counted per email, so switching between test accounts doesn't trigger false lockouts.
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')) . '|' . $request->ip());
        });

        // Prevent password-reset email spam: 3 per minute per email + IP.
        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(3)->by(mb_strtolower((string) $request->input('email')) . '|' . $request->ip());
        });
    }
}

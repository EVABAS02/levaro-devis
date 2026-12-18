<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Cinq essais par minute pour un même email depuis une même adresse IP,
        // et un plafond par IP pour empêcher d'essayer beaucoup d'emails différents.
        RateLimiter::for('login', fn(Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')) . '|' . $request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        RateLimiter::for('register', fn(Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}

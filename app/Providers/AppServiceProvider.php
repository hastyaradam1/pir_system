<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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





public function boot(): void
{
    Schema::defaultStringLength(191); 

        // Public GET pages: / and /login
        RateLimiter::for('public-pages', function (Request $request) {
            return Limit::perMinute(30)->by('public-ip:'.$request->ip());
        });

        // Login POST using ONE input: name="login" (email OR serial)
        RateLimiter::for('login-one-field', function (Request $request) {
            $login = mb_strtolower(trim((string) $request->input('login')));
            $ip    = (string) $request->ip();

            return [
                // general per-IP limit
                Limit::perMinute(30)->by('login-ip:'.$ip),

                // per login value (email/serial) + IP
                Limit::perMinute(20)->by('login-value:'.$login.'|'.$ip),
            ];
        });

        // Any authenticated pages: /home, /profile, /logout, etc.
        RateLimiter::for('auth-pages', function (Request $request) {
            return Limit::perMinute(240)->by(
                $request->user()?->id ?: $request->ip()
            );
        });

        // Student pages
        RateLimiter::for('student-pages', function (Request $request) {
            return Limit::perMinute(120)->by(
                $request->user()?->id ?: $request->ip()
            );
        });

        // Student feedback POST (tighter)
        RateLimiter::for('student-feedback', function (Request $request) {
            return Limit::perMinute(40)->by(
                $request->user()?->id ?: $request->ip()
            );
        });

        RateLimiter::for('backup-actions', function (Request $request) {
            return Limit::perHour(20)->by(
                'backup-actions:'.($request->user()?->id ?: $request->ip())
            );
        });
}


}

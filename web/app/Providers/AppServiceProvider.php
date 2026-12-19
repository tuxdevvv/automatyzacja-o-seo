<?php

namespace App\Providers;

use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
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
        // "2 minuty temu" instead of "2 minutes ago".
        \Illuminate\Support\Carbon::setLocale(config('app.locale'));

        Event::listen(Login::class, fn (Login $e) => Audit::record('login', user: $e->user));
        Event::listen(Logout::class, fn (Logout $e) => $e->user && Audit::record('logout', user: $e->user));
        // Only the typed address is kept: never the password.
        Event::listen(Failed::class, fn (Failed $e) => Audit::record('login.failed', details: [
            'email' => mb_substr((string) ($e->credentials['email'] ?? ''), 0, 190),
        ]));
    }
}

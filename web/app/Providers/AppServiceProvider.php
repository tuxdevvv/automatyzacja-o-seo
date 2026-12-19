<?php

namespace App\Providers;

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
    }
}

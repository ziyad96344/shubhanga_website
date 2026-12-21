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
        // Reviews on the CBSE page: a few per visitor, counted apart from the page's
        // other requests (the plain throttle shares one count across every route).
        \Illuminate\Support\Facades\RateLimiter::for('cbse-review', fn (\Illuminate\Http\Request $request) => \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 5)->by('review|'.$request->ip()));

        // Admin > Settings values override the config defaults.
        \App\Models\Setting::applyToConfig();

        // Admin > Categories replaces the lists in config/catalog.php.
        \App\Models\Category::applyToConfig();

        // Customer-typed text (names, addresses, notes) in emails stays plain text, never a link or formatting.
        \Illuminate\Mail\Markdown::withSecuredEncoding();
    }
}

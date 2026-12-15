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
        // Admin > Settings values override the config defaults.
        \App\Models\Setting::applyToConfig();

        // Admin > Categories replaces the lists in config/catalog.php.
        \App\Models\Category::applyToConfig();

        // Customer-typed text (names, addresses, notes) in emails stays plain text, never a link or formatting.
        \Illuminate\Mail\Markdown::withSecuredEncoding();
    }
}

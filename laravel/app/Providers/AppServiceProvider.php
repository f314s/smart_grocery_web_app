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
        // Note: anonymous Blade components live in `resources/views/components/`
        // and are auto-discovered. The layout lives at
        // `resources/views/components/layouts/app.blade.php` so `<x-layouts.app>`
        // resolves without any registration here.
    }
}
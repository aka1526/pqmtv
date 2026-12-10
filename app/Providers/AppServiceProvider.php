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
        // Thai "5 วินาทีที่แล้ว" style relative times on the admin pages
        \Illuminate\Support\Carbon::setLocale('th');
    }
}

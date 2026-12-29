<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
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
        Paginator::defaultView('vendor.pagination.sitama');
        Paginator::defaultSimpleView('vendor.pagination.sitama');

        if (
            request()->header('x-forwarded-proto') === 'https'
            || str_contains((string) request()->getHost(), 'ngrok')
        ) {
            URL::forceScheme('https');
        }
    }
}

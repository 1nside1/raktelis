<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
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
        // Loading a relation separately for every row is slow. Locally and in tests that is an error,
        // so we notice it. In production the page still works, only slower.
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}

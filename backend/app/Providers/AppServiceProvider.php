<?php

namespace App\Providers;

use App\Services\Payment\PaymentProvider;
use App\Services\Payment\SimulatedPaymentProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Whoever asks for a PaymentProvider gets this one. A real one would replace it here.
        $this->app->bind(PaymentProvider::class, SimulatedPaymentProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Loading a relation separately for every row is slow. Locally and in tests that is an error,
        // so we notice it. In production the page still works, only slower.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Wait until a request needs the rate limiter. It opens the cache, which may be in the database, and
        // Laravel must also start without one: Render has no DB_URL while it builds the image.
        $this->callAfterResolving(RateLimiter::class, $this->limitRequests(...));
    }

    /** How often one visitor may call these routes. They count by IP, because the demo account is shared. */
    private function limitRequests(RateLimiter $limiter): void
    {
        $limiter->for('login', function (Request $request) {
            $email = is_string($request->input('email')) ? Str::lower($request->input('email')) : '';

            return [
                // Email and IP together: a stranger who guesses wrong only locks out themselves.
                Limit::perMinute(5)->by("email:{$email}|{$request->ip()}"),
                // All emails together, against trying one password on many accounts.
                Limit::perMinute(20)->by("ip:{$request->ip()}"),
            ];
        });

        $limiter->for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        $limiter->for('demo', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        $limiter->for('suggest', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        $limiter->for('cart', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // User and IP together: people who share the demo account do not use up each other's limit.
        $limiter->for('place-order', fn (Request $request) => [
            Limit::perMinute(5)->by("minute:{$request->user()->id}|{$request->ip()}"),
            Limit::perHour(20)->by("hour:{$request->user()->id}|{$request->ip()}"),
        ]);
        $limiter->for('end-order', fn (Request $request) => Limit::perMinute(30)->by("{$request->user()->id}|{$request->ip()}"));
    }
}

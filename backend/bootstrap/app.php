<?php

use App\Http\Middleware\NeverStore;
use App\Http\Middleware\UseVisitorIp;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // every route in this file starts with /api
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Runs before everything else, so the next step reads the visitor's real IP address.
        $middleware->prepend(UseVisitorIp::class);

        // Render puts a proxy in front of the app. Trust its headers, so Laravel knows the visitor's IP address
        // and that the request used HTTPS.
        $middleware->trustProxies(at: '*');

        // Laravel looks for a route named "login", which we do not have. That page belongs to React.
        $middleware->redirectGuestsTo('/login');

        // Laravel sorts middleware and would run sign-in first, so a 401 would miss NeverStore's header.
        // EncryptCookies is the first step of "web".
        $middleware->prependToPriorityList(before: EncryptCookies::class, prepend: NeverStore::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API errors are always JSON, never an HTML page.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();

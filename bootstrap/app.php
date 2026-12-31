<?php

use App\Http\Middleware\SiteHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trusted proxies come from config/trustedproxy.php: .env is not loaded yet here.
        $middleware->append(SiteHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Keys and tokens are not kept in the session when a form is sent back.
        $exceptions->dontFlash(['google_key', 'square_token', 'square_webhook_key', 'sms_token', 'secret', 'backup_file_password']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

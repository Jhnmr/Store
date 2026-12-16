<?php

use App\Http\Middleware\ApplyStorePreferences;
use App\Http\Middleware\PreviewTemplate;
use App\Http\Middleware\SecurityHeaders;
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
        // Rastreo avisa los cambios de estado con su propia firma (ver RastreoWebhookController).
        $middleware->validateCsrfTokens(except: ['webhooks/rastreo']);
        $middleware->web(append: [
            ApplyStorePreferences::class,
            SecurityHeaders::class,
            PreviewTemplate::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

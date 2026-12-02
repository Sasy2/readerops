<?php

use App\Exceptions\ApiErrorRenderer;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // No Sanctum: API auth uses Supabase access tokens (see the auth epic, #8).
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [ForceJsonResponse::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // X-13: one error shape for every /api failure (see docs/api.md > Errors).
        $exceptions->render(
            fn (Throwable $exception, Request $request) => $request->is('api/*')
                ? ApiErrorRenderer::render($exception, $request)
                : null,
        );
    })->create();

<?php

use App\Exceptions\ApiErrorRenderer;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\AuthenticateWithSupabase;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\RedirectToHttps;
use App\Logging\ExceptionSummary;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // No Sanctum: API auth uses Supabase access tokens (see the auth epic, #8).
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First, so the request id is in the log context before anything can fail (X-07).
        $middleware->prepend(AssignRequestId::class);
        // After TrustProxies (built in), so a request that reached the proxy over HTTPS counts as secure.
        $middleware->append(RedirectToHttps::class);
        $middleware->api(prepend: [ForceJsonResponse::class]);
        // X-12: the `api` rate limiter is defined in AppServiceProvider.
        $middleware->throttleApi();
        // docs/auth.md: verifies the Supabase access token and loads the profile.
        $middleware->alias([
            'auth.supabase' => AuthenticateWithSupabase::class,
            // X-01, X-02: role:admin, role:distributor (after auth.supabase).
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // X-14: one redacted line per unhandled exception instead of Laravel's default
        // report, whose message and trace arguments can hold personal data.
        $exceptions->report(
            fn (Throwable $exception) => Log::error('Unhandled exception', ExceptionSummary::for($exception)),
        )->stop();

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

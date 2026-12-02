<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns every exception on an /api route into one JSON shape (X-13), so the client
 * handles errors in one place:
 *
 *     { "error": { "code", "message", "details", "request_id" } }
 *
 * Messages come from a fixed table, never from the exception, so model names, SQL and
 * file paths cannot leak. Only with APP_DEBUG=true does a 500 carry debug details.
 */
class ApiErrorRenderer
{
    /**
     * Machine-readable code and a short, safe message per HTTP status. The Swagger
     * docs read this table too (App\OpenApi\ApiErrorResponseExtension).
     *
     * @var array<int, array{0: string, 1: string}>
     */
    public const ERRORS = [
        400 => ['bad_request', 'The request is not valid.'],
        401 => ['unauthenticated', 'Sign in to continue.'],
        403 => ['forbidden', 'You are not allowed to do this.'],
        404 => ['not_found', 'Not found.'],
        405 => ['method_not_allowed', 'This method is not allowed here.'],
        409 => ['conflict', 'This conflicts with the current state.'],
        422 => ['validation_failed', 'Some fields are not valid.'],
        429 => ['too_many_requests', 'Too many requests. Try again later.'],
        500 => ['server_error', 'Something went wrong on the server.'],
        503 => ['service_unavailable', 'The service is unavailable. Try again later.'],
    ];

    /**
     * Render an exception as the API error shape.
     *
     * @return JsonResponse|null null when the exception already carries its own response
     */
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        // A deliberate, ready-made response (e.g. from a Form Request): let Laravel send it.
        if ($exception instanceof HttpResponseException) {
            return null;
        }

        $status = self::statusFor($exception);
        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

        return new JsonResponse([
            'error' => [
                'code' => self::codeFor($status),
                'message' => self::messageFor($status),
                'details' => self::detailsFor($exception, $status),
                // Set by the request-id middleware (#5); echoed so a user's report can be traced.
                'request_id' => $request->headers->get('X-Request-Id'),
            ],
        ], $status, $headers);
    }

    /**
     * The machine-readable error code for an HTTP status, e.g. 404 → "not_found".
     */
    public static function codeFor(int $status): string
    {
        return self::ERRORS[$status][0]
            ?? Str::snake(Str::lower(Response::$statusTexts[$status] ?? 'error'));
    }

    /**
     * The safe, user-facing message for an HTTP status.
     */
    public static function messageFor(int $status): string
    {
        return self::ERRORS[$status][1] ?? (Response::$statusTexts[$status] ?? 'Error').'.';
    }

    private static function statusFor(Throwable $exception): int
    {
        return match (true) {
            $exception instanceof ValidationException => $exception->status,
            $exception instanceof AuthenticationException => 401,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };
    }

    /**
     * Field errors for a 422; debug information for a 500 only when APP_DEBUG=true.
     *
     * @return array<string, mixed>|null
     */
    private static function detailsFor(Throwable $exception, int $status): ?array
    {
        if ($exception instanceof ValidationException) {
            return $exception->errors();
        }

        if ($status >= 500 && config('app.debug')) {
            return ['debug' => [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile().':'.$exception->getLine(),
            ]];
        }

        return null;
    }
}

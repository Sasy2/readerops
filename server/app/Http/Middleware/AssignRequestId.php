<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request an id (X-07) so a problem a user reports can be found in the logs:
 * reuses the client's X-Request-Id when it is safe, otherwise generates a UUID; adds it
 * to the log context and to the response header; logs any 5xx no exception report covers.
 */
class AssignRequestId
{
    public const HEADER = 'X-Request-Id';

    /**
     * Client ids are written into logs, so only plain, short ids are accepted
     * (no spaces or newlines that could forge log lines).
     */
    private const SAFE_ID = '/\A[A-Za-z0-9._-]{8,128}\z/';

    public function __construct(private ExceptionHandler $exceptions) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestIdFor($request);

        // Seen by the API error body (ApiErrorRenderer) and by every log line of this request.
        $request->headers->set(self::HEADER, $requestId);
        Context::add('request_id', $requestId);

        $response = $next($request);
        $response->headers->set(self::HEADER, $requestId);

        $this->logUnreportedServerError($request, $response);

        return $response;
    }

    private function requestIdFor(Request $request): string
    {
        $clientId = (string) $request->headers->get(self::HEADER, '');

        return preg_match(self::SAFE_ID, $clientId) ? $clientId : (string) Str::uuid();
    }

    /**
     * Every 5xx gets exactly one log line: unhandled exceptions are logged when reported
     * (bootstrap/app.php); this covers the rest, e.g. abort(503) or a returned 503.
     */
    private function logUnreportedServerError(Request $request, Response $response): void
    {
        if ($response->getStatusCode() < 500) {
            return;
        }

        $exception = $response->exception ?? null;
        if ($exception !== null && $this->exceptions->shouldReport($exception)) {
            return;
        }

        // Path only, never the query string: it can hold a phone number (?phone=…).
        Log::error('Server error response', [
            'status' => $response->getStatusCode(),
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'exception' => $exception ? $exception::class : null,
        ]);
    }
}

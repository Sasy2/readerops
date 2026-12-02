<?php

namespace App\Logging;

use Illuminate\Database\QueryException;
use Throwable;

/**
 * The log context for an unhandled exception: enough to debug it, nothing personal (X-14).
 */
class ExceptionSummary
{
    private const TRACE_FRAMES = 15;

    /**
     * Build the log context for an exception.
     *
     * @return array{exception: class-string, message: string, at: string, trace: list<string>}
     */
    public static function for(Throwable $exception): array
    {
        return [
            'exception' => $exception::class,
            'message' => self::messageFor($exception),
            'at' => self::relative($exception->getFile()).':'.$exception->getLine(),
            'trace' => self::traceFor($exception),
        ];
    }

    /**
     * A query error's own message includes the SQL with its bound values (phone numbers,
     * results), so only the database's error text is kept.
     */
    private static function messageFor(Throwable $exception): string
    {
        if ($exception instanceof QueryException) {
            return 'Query failed: '.($exception->getPrevious()?->getMessage() ?? 'SQLSTATE '.$exception->getCode());
        }

        return $exception->getMessage();
    }

    /**
     * Frames as "file:line Class::method": never the call arguments, which can hold any value.
     *
     * @return list<string>
     */
    private static function traceFor(Throwable $exception): array
    {
        $frames = array_slice($exception->getTrace(), 0, self::TRACE_FRAMES);

        return array_map(fn (array $frame): string => trim(sprintf(
            '%s:%s %s%s%s',
            self::relative($frame['file'] ?? '[internal]'),
            $frame['line'] ?? '?',
            $frame['class'] ?? '',
            $frame['type'] ?? '',
            $frame['function'],
        )), $frames);
    }

    private static function relative(string $path): string
    {
        return str_starts_with($path, base_path()) ? substr($path, strlen(base_path()) + 1) : $path;
    }
}

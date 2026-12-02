<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PDOException;
use RuntimeException;
use Tests\TestCase;

/**
 * X-07, X-14: every 5xx is logged once with its request id, and logs hold no personal data.
 */
class LoggingTest extends TestCase
{
    private const PHONE = '0244123456';

    private const JWT = 'eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxMjMifQ.c2lnbmF0dXJl';

    private string $logFile;

    protected function setUp(): void
    {
        parent::setUp();

        // The real file channel config (with its redaction tap), written to a throwaway file.
        $this->logFile = storage_path('logs/test-'.uniqid().'.log');
        config([
            'logging.channels.test_file' => array_merge(config('logging.channels.single'), ['path' => $this->logFile]),
            'logging.default' => 'test_file',
        ]);

        Route::middleware('api')->prefix('api/test-logs')->group(function () {
            Route::get('crash', fn () => throw new RuntimeException('Insert failed for '.self::PHONE.' with Bearer '.self::JWT));
            Route::get('query', fn () => throw new QueryException(
                'pgsql', 'insert into customers (phone) values (?)', [self::PHONE],
                new PDOException('SQLSTATE[23505]: Unique violation: duplicate key value'),
            ));
            Route::get('unavailable', fn () => abort(503));
        });
    }

    protected function tearDown(): void
    {
        File::delete($this->logFile);

        parent::tearDown();
    }

    public function test_a_500_writes_one_redacted_line_with_the_request_id(): void
    {
        $this->getJson('/api/test-logs/crash', ['X-Request-Id' => 'trace-me-123'])->assertStatus(500);

        $line = $this->onlyLogLine();
        $this->assertStringContainsString('Unhandled exception', $line);
        $this->assertStringContainsString('"request_id":"trace-me-123"', $line);
        $this->assertStringContainsString(RuntimeException::class, $line);
        $this->assertStringNotContainsString(self::PHONE, $line);
        $this->assertStringNotContainsString('eyJhbGciOiJIUzI1NiJ9', $line);
    }

    public function test_a_failed_query_is_logged_without_its_sql_or_values(): void
    {
        $this->getJson('/api/test-logs/query')->assertStatus(500);

        $line = $this->onlyLogLine();
        $this->assertStringContainsString('Unique violation', $line);
        $this->assertStringNotContainsString('insert into customers', $line);
        $this->assertStringNotContainsString(self::PHONE, $line);
    }

    public function test_an_http_5xx_without_an_unhandled_exception_is_logged_once(): void
    {
        $this->getJson('/api/test-logs/unavailable')->assertStatus(503);

        $line = $this->onlyLogLine();
        $this->assertStringContainsString('Server error response', $line);
        $this->assertStringContainsString('"status":503', $line);
    }

    public function test_the_health_check_503_is_logged_once_without_the_query_string(): void
    {
        DB::shouldReceive('select')->andThrow(new RuntimeException('connection refused'));

        $this->getJson('/api/health?phone='.self::PHONE)->assertStatus(503);

        $line = $this->onlyLogLine();
        $this->assertStringContainsString('"path":"/api/health"', $line);
        $this->assertStringNotContainsString(self::PHONE, $line);
    }

    public function test_client_errors_are_not_logged(): void
    {
        $this->getJson('/api/does-not-exist')->assertNotFound();

        $this->assertSame([], $this->logLines());
    }

    public function test_sensitive_context_is_redacted_in_any_log_call(): void
    {
        Log::info('Customer registered', ['phone' => self::PHONE, 'pin' => '1234', 'outcome' => 'BUY', 'region' => 'Ashanti']);

        $line = $this->onlyLogLine();
        $this->assertStringContainsString('"region":"Ashanti"', $line);
        $this->assertStringNotContainsString(self::PHONE, $line);
        $this->assertStringNotContainsString('1234', $line);
        $this->assertStringNotContainsString('BUY', $line);
    }

    private function onlyLogLine(): string
    {
        $lines = $this->logLines();
        $this->assertCount(1, $lines, "Expected exactly one log line, got:\n".implode("\n", $lines));

        return $lines[0];
    }

    /**
     * @return list<string>
     */
    private function logLines(): array
    {
        if (! File::exists($this->logFile)) {
            return [];
        }

        return array_values(array_filter(explode("\n", File::get($this->logFile))));
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Tests\TestCase;

/**
 * X-13: every /api failure has the shape { error: { code, message, details, request_id } }.
 */
class ApiErrorShapeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Throwaway routes that fail on purpose; they exist only in these tests.
        Route::middleware('api')->prefix('api/test-errors')->group(function () {
            Route::get('unauthenticated', fn () => throw new AuthenticationException);
            Route::get('forbidden', fn () => throw new AuthorizationException('Policy said no'));
            Route::get('missing-model', fn () => throw (new ModelNotFoundException)->setModel('App\Models\Secret', [42]));
            Route::post('validation', fn () => Validator::make(request()->all(), ['phone' => 'required'])->validate());
            Route::get('throttled', fn () => 'ok')->middleware('throttle:1,1');
            Route::get('crash', fn () => throw new RuntimeException('SQLSTATE[42P01]: select * from secrets'));
            Route::get('ready-made', fn () => throw new HttpResponseException(response()->json(['kept' => true], 418)));
        });
    }

    public function test_401_when_not_signed_in(): void
    {
        $this->getJson('/api/test-errors/unauthenticated')
            ->assertStatus(401)
            ->assertExactJson($this->error('unauthenticated', 'Sign in to continue.'));
    }

    public function test_403_hides_the_policy_message(): void
    {
        $this->getJson('/api/test-errors/forbidden')
            ->assertStatus(403)
            ->assertExactJson($this->error('forbidden', 'You are not allowed to do this.'));
    }

    public function test_404_for_an_unknown_route(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertStatus(404)
            ->assertExactJson($this->error('not_found', 'Not found.'));
    }

    public function test_404_for_a_missing_model_does_not_leak_the_model_name(): void
    {
        $this->getJson('/api/test-errors/missing-model')
            ->assertStatus(404)
            ->assertExactJson($this->error('not_found', 'Not found.'));
    }

    public function test_405_for_a_wrong_method_keeps_the_allow_header(): void
    {
        $this->postJson('/api/health')
            ->assertStatus(405)
            ->assertHeader('Allow')
            ->assertExactJson($this->error('method_not_allowed', 'This method is not allowed here.'));
    }

    public function test_422_puts_field_errors_in_details(): void
    {
        $this->postJson('/api/test-errors/validation', [])
            ->assertStatus(422)
            ->assertExactJson($this->error('validation_failed', 'Some fields are not valid.', [
                'phone' => ['The phone field is required.'],
            ]));
    }

    public function test_429_after_the_rate_limit_keeps_retry_after(): void
    {
        $this->getJson('/api/test-errors/throttled')->assertOk();

        $this->getJson('/api/test-errors/throttled')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertExactJson($this->error('too_many_requests', 'Too many requests. Try again later.'));
    }

    public function test_500_hides_sql_and_traces_when_debug_is_off(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/test-errors/crash')
            ->assertStatus(500)
            ->assertExactJson($this->error('server_error', 'Something went wrong on the server.'));

        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertStringNotContainsString('trace', $response->getContent());
    }

    public function test_500_shows_debug_details_only_when_debug_is_on(): void
    {
        config(['app.debug' => true]);

        $this->getJson('/api/test-errors/crash')
            ->assertStatus(500)
            ->assertJsonPath('error.code', 'server_error')
            ->assertJsonPath('error.details.debug.exception', RuntimeException::class)
            ->assertJsonMissingPath('error.details.debug.trace');
    }

    public function test_request_id_is_echoed_from_the_request_header(): void
    {
        $this->getJson('/api/does-not-exist', ['X-Request-Id' => 'req-123'])
            ->assertStatus(404)
            ->assertJsonPath('error.request_id', 'req-123');
    }

    public function test_a_ready_made_response_is_passed_through_untouched(): void
    {
        $this->getJson('/api/test-errors/ready-made')
            ->assertStatus(418)
            ->assertExactJson(['kept' => true]);
    }

    /**
     * The expected error body.
     *
     * @param  array<string, mixed>|null  $details
     * @return array<string, mixed>
     */
    private function error(string $code, string $message, ?array $details = null): array
    {
        return ['error' => [
            'code' => $code,
            'message' => $message,
            'details' => $details,
            'request_id' => null,
        ]];
    }
}

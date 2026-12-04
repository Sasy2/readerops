<?php

namespace Tests\Unit;

use App\Logging\Redactor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * X-14: what the log redaction hides and what it must leave readable.
 */
class RedactorTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function phoneNumbers(): array
    {
        return [
            'local' => ['0244123456'],
            'international' => ['+233244123456'],
            'spaced' => ['024 412 3456'],
            'international spaced' => ['+233 24 412 3456'],
        ];
    }

    #[DataProvider('phoneNumbers')]
    public function test_phone_numbers_in_text_are_masked(string $phone): void
    {
        $this->assertSame('Call [redacted] now', Redactor::redactText("Call $phone now"));
    }

    public function test_tokens_in_text_are_masked(): void
    {
        $this->assertSame('Bearer [redacted]', Redactor::redactText('Bearer abc.def.ghi'));
        $this->assertSame('jwt [redacted]', Redactor::redactText('jwt eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxIn0.c2ln'));
    }

    public function test_dates_times_uuids_and_small_numbers_stay_readable(): void
    {
        $text = 'At 2026-12-02 17:02:43 request 9f1c2a4e-1234-4123-8123-412345678901 took 250ms, status 503, line 42';

        $this->assertSame($text, Redactor::redactText($text));
    }

    public function test_sensitive_keys_are_masked_at_any_depth(): void
    {
        $redacted = Redactor::redactArray([
            'region' => 'Ashanti',
            'customer' => ['phone' => '0244123456', 'customer_phone' => 'x', 'date_of_birth' => '1968-03-14', 'name_initial' => 'A'],
            'Authorization' => 'Bearer abc',
            'X-Api-Token' => 'abc',
            'pin' => '1234',
            'screening' => ['outcome' => 'BUY', 'recommended_power' => 2.0, 'trials' => [1, 0, 1]],
        ]);

        $this->assertSame([
            'region' => 'Ashanti',
            'customer' => ['phone' => '[redacted]', 'customer_phone' => '[redacted]', 'date_of_birth' => '[redacted]', 'name_initial' => 'A'],
            'Authorization' => '[redacted]',
            'X-Api-Token' => '[redacted]',
            'pin' => '[redacted]',
            'screening' => ['outcome' => '[redacted]', 'recommended_power' => '[redacted]', 'trials' => '[redacted]'],
        ], $redacted);
    }

    public function test_short_key_words_do_not_mask_unrelated_keys(): void
    {
        $data = ['shipping' => 'yes', 'mapping' => 'ok', 'spinner' => 'on'];

        $this->assertSame($data, Redactor::redactArray($data));
    }
}

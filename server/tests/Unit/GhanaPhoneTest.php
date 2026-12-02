<?php

namespace Tests\Unit;

use App\Auth\GhanaPhone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The server builds the same login email as the client (client/src/lib/phone.ts). The first
 * cases of each provider are copied from client/src/lib/phone.test.ts: keep them in step.
 */
class GhanaPhoneTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function acceptedNumbers(): array
    {
        return [
            // From client/src/lib/phone.test.ts
            'national' => ['0241234567', '+233241234567'],
            'spaced' => ['024 123 4567', '+233241234567'],
            'dashed' => ['024-123-4567', '+233241234567'],
            'international spaced' => ['+233 24 123 4567', '+233241234567'],
            'international without plus' => ['233241234567', '+233241234567'],
            'brackets' => ['(055) 123 4567', '+233551234567'],
            // Server-only extra: a non-breaking space pasted from a document (JS \s strips it too)
            'non-breaking space' => ["024\u{00A0}123\u{00A0}4567", '+233241234567'],
        ];
    }

    #[DataProvider('acceptedNumbers')]
    public function test_it_accepts_ghana_numbers(string $input, string $expected): void
    {
        $this->assertSame($expected, GhanaPhone::normalize($input));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedNumbers(): array
    {
        return [
            // From client/src/lib/phone.test.ts
            'empty' => [''],
            'too short' => ['024123456'],
            'too long' => ['02412345678'],
            'national number starting with 0' => ['0041234567'],
            'another country' => ['+44 7700 900123'],
            'letters' => ['024 ABC 4567'],
        ];
    }

    #[DataProvider('rejectedNumbers')]
    public function test_it_rejects_anything_else(string $input): void
    {
        $this->assertNull(GhanaPhone::normalize($input));
    }

    public function test_the_login_email_is_on_the_reserved_invalid_domain(): void
    {
        // From client/src/lib/phone.test.ts
        $this->assertSame('233241234567@phone.readerops.invalid', GhanaPhone::loginEmail('+233241234567'));
    }
}

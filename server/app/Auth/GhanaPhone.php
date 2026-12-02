<?php

namespace App\Auth;

/**
 * Ghana phone numbers, and the Supabase login email a distributor's phone becomes
 * (docs/auth.md > Distributor sign-in).
 *
 * Supabase phone + password sign-in needs a paid SMS provider, so a phone-based login is a
 * Supabase account whose email is built from the phone number, with the PIN as password.
 * The `.invalid` top-level domain is reserved (RFC 2606) and can never receive mail.
 *
 * MUST match client/src/lib/phone.ts exactly: the client builds the same email at sign-in.
 * GhanaPhoneTest uses the client's own test cases.
 */
final class GhanaPhone
{
    private const COUNTRY_CODE = '233';

    private const LOGIN_DOMAIN = 'phone.readerops.invalid';

    /**
     * A Ghana number as people type it ("024 123 4567", "+233 24 123 4567", "233241234567")
     * as E.164 ("+233241234567"), or null when it is not a Ghana number.
     */
    public static function normalize(string $input): ?string
    {
        // Same characters the client strips: whitespace (JS \s includes Unicode spaces), - ( ) .
        $digits = preg_replace('/[\s\p{Z}\x{FEFF}\-().]/u', '', $input) ?? '';
        $digits = preg_replace('/^\+/', '', $digits) ?? '';

        if (preg_match('/^\d+$/', $digits) !== 1) {
            return null;
        }

        // National numbers are 0 + 9 digits; international ones are 233 + the same 9 digits.
        $national = match (true) {
            str_starts_with($digits, self::COUNTRY_CODE) => substr($digits, strlen(self::COUNTRY_CODE)),
            str_starts_with($digits, '0') => substr($digits, 1),
            default => null,
        };

        if ($national === null || preg_match('/^[1-9]\d{8}$/', $national) !== 1) {
            return null;
        }

        return '+'.self::COUNTRY_CODE.$national;
    }

    /**
     * The internal Supabase login for an E.164 phone, e.g. "233241234567@phone.readerops.invalid".
     */
    public static function loginEmail(string $e164Phone): string
    {
        return ltrim($e164Phone, '+').'@'.self::LOGIN_DOMAIN;
    }
}

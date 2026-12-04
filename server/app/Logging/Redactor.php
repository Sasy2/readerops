<?php

namespace App\Logging;

/**
 * Removes personal data from anything about to be logged (X-14): phone numbers, PINs,
 * tokens, passwords and screening results. Applied to every log line by
 * RedactSensitiveData; call it directly when building a log message by hand.
 */
class Redactor
{
    public const MASK = '[redacted]';

    /**
     * Keys whose values are always hidden, compared in lower case with `-` read as `_`.
     */
    private const SENSITIVE_KEYS = [
        // Identity and credentials
        'phone', 'phone_number', 'msisdn', 'pin', 'pin_hash', 'password', 'password_confirmation',
        'token', 'access_token', 'refresh_token', 'authorization', 'cookie', 'set_cookie',
        'secret', 'api_key', 'service_role_key',
        // Customer details (C-02)
        'date_of_birth',
        // Screening results (S-75: never exposed outside the screening record)
        'outcome', 'result', 'results', 'reason', 'acuity', 'trials', 'symbol_records',
        'last_passed', 'recommended_power', 'lens_power',
    ];

    /**
     * Keys containing any of these words are hidden too, e.g. `customer_phone`, `x_api_token`.
     */
    private const SENSITIVE_KEY_PARTS = ['phone', 'password', 'token', 'secret'];

    /**
     * Masks free text. Phone numbers: 9–14 digits, optionally with a leading + and single
     * spaces (0244123456, +233 24 412 3456). Dates, times and UUIDs do not match.
     */
    private const TEXT_PATTERNS = [
        '/\bBearer\s+\S+/i' => 'Bearer '.self::MASK,
        '/\beyJ[\w-]+\.[\w-]+\.[\w-]+/' => self::MASK,
        '/(?<![\w.:\/-])\+?\d(?: ?\d){8,13}(?![\w.:\/-])/' => self::MASK,
    ];

    /**
     * Redact a value of any type: arrays recursively by key, strings by pattern.
     */
    public static function redact(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => self::redactArray($value),
            is_string($value) => self::redactText($value),
            default => $value,
        };
    }

    /**
     * Redact an array: sensitive keys are masked, every other value is redacted recursively.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function redactArray(array $data): array
    {
        foreach ($data as $key => $value) {
            $data[$key] = is_string($key) && self::isSensitiveKey($key)
                ? self::MASK
                : self::redact($value);
        }

        return $data;
    }

    /**
     * Mask phone numbers and tokens in free text.
     */
    public static function redactText(string $text): string
    {
        return (string) preg_replace(array_keys(self::TEXT_PATTERNS), array_values(self::TEXT_PATTERNS), $text);
    }

    private static function isSensitiveKey(string $key): bool
    {
        $key = str_replace('-', '_', strtolower($key));

        if (in_array($key, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        foreach (self::SENSITIVE_KEY_PARTS as $part) {
            if (str_contains($key, $part)) {
                return true;
            }
        }

        return false;
    }
}

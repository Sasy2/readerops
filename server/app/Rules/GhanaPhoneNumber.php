<?php

namespace App\Rules;

use App\Auth\GhanaPhone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A Ghana mobile number in any common written form ("024 123 4567", "+233 24 123 4567").
 * Use with a phone field, e.g. ['phone' => ['required', 'string', new GhanaPhoneNumber]],
 * then GhanaPhone::normalize() to store it as +233XXXXXXXXX.
 */
class GhanaPhoneNumber implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || GhanaPhone::normalize($value) === null) {
            $fail('Enter a Ghana phone number, for example 024 123 4567.');
        }
    }
}

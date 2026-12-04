<?php

namespace App\Rules;

use App\Models\ProtocolVersion;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A-78: a reading-glasses power Eyecon fits, in dioptres: inside the active protocol's
 * `power_min` to `power_max` and on a config('protocol.power_step') step, e.g. 1.00, 1.25 … 3.00.
 * Until a protocol version is published, the range is config('protocol.power_range').
 */
class LensPower implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! $this->isAllowed((float) $value)) {
            $fail('The :attribute must be a lens power from '.$this->describeRange().'.');
        }
    }

    private function isAllowed(float $power): bool
    {
        ['min' => $min, 'max' => $max] = $this->powerRange();

        if ($power < $min || $power > $max) {
            return false;
        }

        // Count in hundredths of a dioptre so 0.25 steps are compared as whole numbers,
        // without float remainders (2.25 / 0.25 is not always exactly 9 in floating point).
        $hundredths = $power * 100;
        $step = (int) round(config('protocol.power_step') * 100);

        return abs($hundredths - round($hundredths)) < 1e-6
            && (int) round($hundredths - $min * 100) % $step === 0;
    }

    private function describeRange(): string
    {
        ['min' => $min, 'max' => $max] = $this->powerRange();

        return sprintf('%.2f to %.2f in steps of %.2f', $min, $max, config('protocol.power_step'));
    }

    /**
     * @return array{min: float, max: float} in dioptres
     */
    private function powerRange(): array
    {
        $active = ProtocolVersion::active();

        return $active === null
            ? config('protocol.power_range')
            : ['min' => $active->power_min, 'max' => $active->power_max];
    }
}

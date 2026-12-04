<?php

namespace Tests\Feature;

use App\Rules\LensPower;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A-78: stock is counted per lens power, and only powers inside the protocol's range, on its
 * step, are accepted. Feature test because the rule reads config/protocol.php.
 */
class LensPowerRuleTest extends TestCase
{
    /**
     * @return array<string, array{0: mixed}>
     */
    public static function allowedPowers(): array
    {
        return [
            'lowest' => [1.0],
            'highest' => [3.0],
            'quarter step' => [2.25],
            'as a string' => ['1.75'],
            'whole number' => [2],
        ];
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function refusedPowers(): array
    {
        return [
            'below the range' => [0.75],
            'above the range' => [3.25],
            'off the step' => [2.1],
            'more decimals' => [2.255],
            'negative' => [-2.0],
            'not a number' => ['two'],
        ];
    }

    #[DataProvider('allowedPowers')]
    public function test_a_power_in_the_range_on_the_step_passes(mixed $power): void
    {
        $this->assertTrue($this->validate($power)->passes());
    }

    #[DataProvider('refusedPowers')]
    public function test_any_other_power_fails(mixed $power): void
    {
        $this->assertTrue($this->validate($power)->fails());
    }

    public function test_the_range_comes_from_the_protocol_config(): void
    {
        config(['protocol.power_range' => ['min' => 1.0, 'max' => 3.5]]);

        $this->assertTrue($this->validate(3.5)->passes());
        $this->assertSame(
            ['The lens power must be a lens power from 1.00 to 3.50 in steps of 0.25.'],
            $this->validate(4.0)->errors()->get('lens_power'),
        );
    }

    private function validate(mixed $power): \Illuminate\Validation\Validator
    {
        return Validator::make(['lens_power' => $power], ['lens_power' => [new LensPower]]);
    }
}

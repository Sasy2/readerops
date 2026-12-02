<?php

namespace Tests\Feature;

use App\Rules\GhanaPhoneNumber;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * The validation rule endpoints use for phone fields (e.g. registering a distributor, #20).
 */
class GhanaPhoneNumberRuleTest extends TestCase
{
    public function test_ghana_numbers_pass_in_any_common_form(): void
    {
        foreach (['0241234567', '024 123 4567', '+233 24 123 4567', '(055) 123 4567'] as $phone) {
            $this->assertTrue($this->validate($phone)->passes(), "$phone should pass");
        }
    }

    public function test_anything_else_fails_with_a_plain_message(): void
    {
        foreach (['024123456', '+44 7700 900123', '024 ABC 4567'] as $phone) {
            $validator = $this->validate($phone);

            $this->assertTrue($validator->fails(), "$phone should fail");
        }

        $this->assertSame(['Enter a Ghana phone number, for example 024 123 4567.'], $this->validate('12345')->errors()->get('phone'));
    }

    public function test_an_empty_phone_is_caught_by_required(): void
    {
        // Laravel skips custom rules for empty values, so endpoints pair it with 'required'.
        $validator = Validator::make(['phone' => ''], ['phone' => ['required', new GhanaPhoneNumber]]);

        $this->assertTrue($validator->fails());
    }

    public function test_a_non_string_fails(): void
    {
        $this->assertTrue($this->validate(241234567)->fails());
    }

    private function validate(mixed $phone): \Illuminate\Validation\Validator
    {
        return Validator::make(['phone' => $phone], ['phone' => [new GhanaPhoneNumber]]);
    }
}

<?php

namespace App\Http\Requests\Distributor;

use App\Rules\GhanaPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of POST /api/distributor/customers (D-08, D-09). The customer is always registered by
 * the signed-in distributor, who records their consent (X-15).
 */
class RegisterCustomerRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Any written form of a Ghana mobile number; stored as `+233XXXXXXXXX`, encrypted. */
            'phone' => ['required', 'string', new GhanaPhoneNumber],
            'name' => ['required', 'string', 'max:120'],
            /** `YYYY-MM-DD`, in the past. */
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'sex' => ['required', 'string', Rule::in(['female', 'male'])],
            /** The language the customer chose, e.g. `en`. */
            'language' => ['required', 'string', 'max:16'],
            /**
             * D-09, X-15: must be `true`. The customer agreed to their data being stored.
             *
             * @var bool
             */
            'consent' => ['required', 'boolean', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.required' => 'Ask the customer for consent before saving.',
            'consent.accepted' => 'Ask the customer for consent before saving.',
        ];
    }
}

<?php

namespace App\Http\Requests\Distributor;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Query of GET /api/distributor/customers: the signed-in distributor's own customers (D-06),
 * optionally searched.
 */
class ListCustomersRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /**
             * Part of the customer's name, ignoring case. Not a phone number: a phone never goes
             * in a URL (X-14); find one with POST /api/distributor/customers/lookup.
             */
            'search' => ['nullable', 'string', 'max:120'],
            /** Page number, 50 customers per page. */
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

<?php

namespace App\Http\Requests\Distributor;

use App\Rules\GhanaPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/distributor/customers/lookup (D-06). The phone is in the body, not the
 * query string, so it never lands in a URL, an access log or the browser history (X-14).
 */
class FindCustomerRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Any written form of a Ghana mobile number, e.g. `024 123 4567` or `+233241234567`. */
            'phone' => ['required', 'string', new GhanaPhoneNumber],
        ];
    }
}

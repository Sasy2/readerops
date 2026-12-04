<?php

namespace App\Http\Requests\Admin;

use App\Rules\GhanaPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/admin/distributors (A-02). The admin chooses the login: a 6-digit PIN
 * (sign in with the phone) or a real email and password (docs/auth.md > Distributor sign-in).
 * Who may call it is decided by the route group (role:admin).
 */
class StoreDistributorRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            /** A Ghana mobile number, e.g. `024 123 4567`. Stored as `+233XXXXXXXXX`. */
            'phone' => ['required', 'string', new GhanaPhoneNumber],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            /** The town or village they serve. */
            'community' => ['required', 'string', 'max:120'],
            /** For a phone login: the 6-digit PIN they sign in with. Send this or `email`. */
            'pin' => ['required_without:email', 'prohibits:email,password', 'string', 'digits:6'],
            /** For an email login, instead of `pin`. */
            'email' => ['required_without:pin', 'string', 'email', 'max:255'],
            /** With `email`: the password they sign in with. */
            'password' => ['required_with:email', 'string', 'min:8', 'max:72'],
        ];
    }
}

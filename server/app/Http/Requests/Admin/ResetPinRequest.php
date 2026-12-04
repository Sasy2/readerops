<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of PUT /api/admin/distributors/{distributor}/pin (A-06). Who may call it is decided by
 * the route group (role:admin).
 */
class ResetPinRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** The new 6-digit PIN; the admin passes it on in person. */
            'pin' => ['required', 'string', 'digits:6'],
        ];
    }
}

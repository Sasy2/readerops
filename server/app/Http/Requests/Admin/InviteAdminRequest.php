<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/admin/admins. Who may call it is decided by the route group (role:admin).
 */
class InviteAdminRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** The new admin's email; Supabase sends the invitation here. */
            'email' => ['required', 'string', 'email', 'max:254'],
            /** Shown in the dashboard and in /api/me. */
            'full_name' => ['required', 'string', 'max:120'],
        ];
    }
}

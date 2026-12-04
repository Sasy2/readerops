<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReferralStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of POST /api/admin/referrals/{referral}/close (A-47). Who may call it is decided by
 * the route group (role:admin).
 */
class CloseReferralRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** How it ended: `completed`, `declined` or `unreachable`. */
            'status' => ['required', Rule::enum(ReferralStatus::class)->only(ReferralStatus::closing())],
            /** Optional, e.g. which clinic they went to. Never a diagnosis (S-75). */
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}

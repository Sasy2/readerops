<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReferralStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query of GET /api/admin/referrals. Who may call it is decided by the route group
 * (role:admin).
 */
class ListReferralsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** `open` (the default), `completed`, `declined` or `unreachable`. */
            'status' => ['sometimes', Rule::enum(ReferralStatus::class)],
            /** Only referrals assigned to this distributor. */
            'assigned_to' => ['sometimes', 'uuid'],
        ];
    }
}

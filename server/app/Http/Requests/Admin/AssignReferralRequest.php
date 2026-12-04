<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of PUT /api/admin/referrals/{referral}/assignee (A-46). Who may call it is decided by
 * the route group (role:admin).
 */
class AssignReferralRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** The active distributor who follows it up. */
            'distributor_id' => [
                'required', 'uuid',
                Rule::exists('profiles', 'id')
                    ->where('role', ProfileRole::Distributor->value)
                    ->where('status', ProfileStatus::Active->value),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['distributor_id.exists' => 'Choose an active distributor.'];
    }
}

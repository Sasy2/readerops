<?php

namespace App\Http\Requests\Distributor;

use App\Http\Requests\Admin\CloseReferralRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Body of POST /api/distributor/referrals/{referral}/outcome (D-35). The same statuses and
 * note rules as an admin closing a referral (A-47, S-75), so both are kept in one place.
 */
class RecordReferralOutcomeRequest extends CloseReferralRequest
{
    /**
     * X-01: only the assigned distributor, checked before the body so another distributor's
     * referral answers 403 whatever they send.
     */
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('referral'));
    }
}

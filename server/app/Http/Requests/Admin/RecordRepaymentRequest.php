<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/admin/distributors/{distributor}/repayments (A-62, A-63). Who may call it
 * is decided by the route group (role:admin).
 */
class RecordRepaymentRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** Cash received, in whole pesewas (`5000` is GHS 50.00); at most what they owe. */
            'amount_pesewas' => ['required', 'integer', 'min:1', 'max:2147483647'],
            /** The day the cash was handed over, `YYYY-MM-DD`; not in the future. */
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            /** Optional, e.g. a receipt number. */
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}

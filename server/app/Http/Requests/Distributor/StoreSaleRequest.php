<?php

namespace App\Http\Requests\Distributor;

use App\Enums\PaymentMethod;
use App\Enums\ScreeningOutcome;
use App\Models\Screening;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Body of POST /api/distributor/sales: a sale the phone recorded against a screening. The
 * server checks the screening, never the phone (X-04): it must be the signed-in distributor's
 * own, scored BUY with a confirmed fit, and from the same day (D-26, S-90).
 */
class StoreSaleRequest extends FormRequest
{
    /**
     * The programme runs in Ghana, so "the same day" is a day there. Named rather than taken
     * from app.timezone, so a change to the app's clock can't move the rule.
     */
    private const PROGRAMME_TIMEZONE = 'Africa/Accra';

    /**
     * How far ahead of the server's clock a phone's clock may run before `sold_at` is refused.
     */
    private const CLOCK_SKEW_MINUTES = 5;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** X-06: the same key on a retry returns the sale already stored and sells nothing. */
            'idempotency_key' => ['required', 'uuid'],
            /** A screening you did today, scored BUY with a confirmed fit (D-26, S-90). */
            'screening_id' => ['required', 'uuid', Rule::exists('screenings', 'id')],
            /** D-27, S-89: the lens power sold, from your own stock; one pair leaves it (D-28). */
            'sold_power' => ['required', 'numeric', 'between:0,20'],
            /** D-30 */
            'payment_method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            /** ISO 8601, from the phone's clock: when the sale was made, which may be before it synced. */
            'sold_at' => ['required', 'date', 'before_or_equal:'.now()->addMinutes(self::CLOCK_SKEW_MINUTES)->toIso8601String()],
        ];
    }

    /**
     * D-26, S-90, X-04: checks against the stored screening, once the fields themselves are valid.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $screening = Screening::findOrFail($this->input('screening_id'));
                $error = $this->whyNotSellable($screening, Carbon::parse($this->string('sold_at')->toString()));
                if ($error !== null) {
                    $validator->errors()->add($error[0], $error[1]);
                }
            },
        ];
    }

    /**
     * @return array{0: string, 1: string}|null the field and the message, or null when a sale may be made
     */
    private function whyNotSellable(Screening $screening, Carbon $soldAt): ?array
    {
        // X-01: another distributor's screening is refused like one that doesn't fit.
        if ($screening->distributor_id !== $this->user()?->getAuthIdentifier()) {
            return ['screening_id', 'Choose a screening you did.'];
        }

        // S-90: only the server's BUY counts, and only with the power its fit check confirmed.
        if ($screening->outcome !== ScreeningOutcome::Buy || $screening->outcome_reason !== 'fit_confirmed' || $screening->fit_power === null) {
            return ['screening_id', 'A sale needs a screening scored BUY with a confirmed fit.'];
        }

        // D-26: the same day as the screening, and not before it started.
        $screeningDay = $screening->started_at->copy()->setTimezone(self::PROGRAMME_TIMEZONE)->toDateString();
        if ($soldAt->lt($screening->started_at) || $soldAt->copy()->setTimezone(self::PROGRAMME_TIMEZONE)->toDateString() !== $screeningDay) {
            return ['sold_at', 'A sale must be made on the day of the screening.'];
        }

        return null;
    }
}

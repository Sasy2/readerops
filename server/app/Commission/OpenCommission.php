<?php

namespace App\Commission;

use App\Enums\CommissionStatus;
use App\Models\CommissionLine;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Commission not yet counted on any statement (A-48, D-32). The single place that decides
 * which lines go on a month's statement, so the generator and the distributor's "this month"
 * totals always agree.
 *
 * A line belongs to the month the server verified it in, never the month the phone says the
 * sale happened: `verified_at` is the server's own clock, while `sold_at` comes from the phone
 * and a sale can sync days late. Once a month is over, no line can be verified in it any more,
 * so its statement is complete when generated and its totals never need to change.
 */
class OpenCommission
{
    /**
     * Verified lines on no statement yet, verified before the end of the month. Includes a
     * line from an earlier month whose statement was already generated (it rolls into this one;
     * an open question, see docs/api.md > Commission statements), so a line is never lost and never counted twice.
     *
     * @param  CarbonImmutable  $month  any day in the month
     * @return Builder<CommissionLine>
     */
    public function verifiedThrough(CarbonImmutable $month): Builder
    {
        return CommissionLine::where('status', CommissionStatus::Verified)
            ->whereNull('statement_id')
            ->where('verified_at', '<', $month->startOfMonth()->addMonth());
    }

    /**
     * D-32: what the distributor has earned towards this month's statement, and what is still
     * waiting for a person to review a quality flag. Pending lines are counted whatever month
     * their sale was in: each goes on the statement for the month it is verified.
     *
     * @param  string  $distributorId  only their own lines count
     * @param  CarbonImmutable  $today  the current month
     * @return array{verified_pesewas: int, pending_pesewas: int}
     */
    public function totals(string $distributorId, CarbonImmutable $today): array
    {
        return [
            'verified_pesewas' => (int) $this->verifiedThrough($today)
                ->where('distributor_id', $distributorId)
                ->sum('amount_pesewas'),
            'pending_pesewas' => (int) CommissionLine::where('distributor_id', $distributorId)
                ->where('status', CommissionStatus::Pending)
                ->sum('amount_pesewas'),
        ];
    }
}

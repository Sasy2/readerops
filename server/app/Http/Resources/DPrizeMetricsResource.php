<?php

namespace App\Http\Resources;

use App\Metrics\DPrizeMetrics;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The D-Prize metric set over a period (A-34). Counts only.
 *
 * @mixin DPrizeMetrics
 */
class DPrizeMetricsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'period' => [
                'from' => $this->from,
                'to' => $this->to,
                /** `null` for every region. */
                'region_id' => $this->regionId,
            ],
            /** Q-24: one point per distributor who can sell. */
            'delivery_points' => [
                /** Active distributor accounts trained by `to`. */
                'open' => $this->deliveryPointsOpen,
                /** Distributors who sold at least one pair in the period. */
                'selling' => $this->deliveryPointsSelling,
            ],
            /** A-03: distributors trained, whatever their account status now. */
            'distributors_trained' => [
                'in_period' => $this->trainedInPeriod,
                /** Trained on or before `to`. */
                'to_date' => $this->trainedToDate,
            ],
            /** Q-24: trained distributors who have since stopped. */
            'hub_attrition' => [
                /** Distributors trained at least `stopped_after_days` days before `to`. */
                'trained' => $this->attritionJudged,
                /** Of those, deactivated, or no screening in the `stopped_after_days` days ending on `to`. */
                'stopped' => $this->attritionStopped,
                /** `stopped / trained`, 0 to 1; `null` when no one is judged. */
                'rate' => $this->attritionRate,
                /** From config/metrics.php. */
                'stopped_after_days' => $this->stoppedAfterDays,
            ],
            /** A-37 and SMS that invite people to buy. */
            'demand_building' => [
                /** Outreach activities held in the period. */
                'activities' => $this->demandActivities,
                /** Sum of the activities' estimated `people_reached`. */
                'activity_people_reached' => $this->demandActivityPeopleReached,
                /** Demand-building SMS the provider accepted in the period. */
                'sms_sent' => $this->demandSmsSent,
                /** Different customers those SMS went to. */
                'sms_people_reached' => $this->demandSmsPeopleReached,
            ],
            'screenings' => [
                /** Every screening started in the period. */
                'total' => $this->screenings,
                /** Different people screened in the period. */
                'people' => $this->peopleScreened,
                /** Each person once, by the server's outcome of their latest screening in the period. Sums to `people`. */
                'people_by_outcome' => $this->peopleByOutcome,
            ],
            /** A-33, D-29: sales in the period. */
            'sales' => [
                /** Different people who bought. */
                'people' => $this->peopleWhoBought,
                'first_pair' => $this->firstPairSales,
                'second_pair' => $this->secondPairSales,
            ],
            /** A-45: referrals raised in the period. */
            'referrals' => [
                'made' => $this->referralsMade,
                /** Of those, closed as completed so far. */
                'completed' => $this->referralsCompleted,
            ],
        ];
    }
}

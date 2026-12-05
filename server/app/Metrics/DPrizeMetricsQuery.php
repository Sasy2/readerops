<?php

namespace App\Metrics;

use App\Enums\ProfileStatus;
use App\Enums\ReferralStatus;
use App\Enums\ScreeningOutcome;
use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use App\Models\Customer;
use App\Models\DemandActivity;
use App\Models\Distributor;
use App\Models\Referral;
use App\Models\Sale;
use App\Models\Screening;
use App\Models\SmsMessage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Counts the D-Prize metric set (A-34) in the database, for whole days in Ghana time (UTC).
 * The screening and sales totals come from App\Metrics\UsageMetricsQuery (#54), so both views
 * always agree; this class adds only what the usage view doesn't count. Definitions Q-24
 * leaves open are documented in docs/api.md and their numbers live in config/metrics.php.
 */
class DPrizeMetricsQuery
{
    public function __construct(private UsageMetricsQuery $usage) {}

    /**
     * @param  CarbonImmutable  $from  first day of the period
     * @param  CarbonImmutable  $to  last day of the period, also the day hub attrition is judged on
     * @param  int|null  $regionId  only distributors in this region, their work, and outreach in it
     */
    public function run(CarbonImmutable $from, CarbonImmutable $to, ?int $regionId): DPrizeMetrics
    {
        $from = $from->startOfDay();
        $end = $to->endOfDay();
        $usage = $this->usage->run($from, $to, $regionId);
        $stoppedAfterDays = (int) config('metrics.dprize.stopped_after_days');
        [$judged, $stopped] = $this->hubAttrition($end, $regionId, $stoppedAfterDays);
        $activities = $this->demandActivities($from, $end, $regionId);
        $sms = $this->demandSms($from, $end, $regionId);
        $referrals = $this->referrals($from, $end, $regionId);

        return new DPrizeMetrics(
            from: $usage->from,
            to: $usage->to,
            regionId: $regionId,
            deliveryPointsOpen: $this->openDeliveryPoints($end, $regionId),
            deliveryPointsSelling: $this->usage->inRegion(Sale::query(), $regionId)->whereBetween('sold_at', [$from, $end])->distinct()->count('distributor_id'),
            trainedInPeriod: $this->distributorsInRegion($regionId)->whereBetween('trained_on', [$from->toDateString(), $end->toDateString()])->count(),
            trainedToDate: $this->distributorsInRegion($regionId)->where('trained_on', '<=', $end->toDateString())->count(),
            attritionJudged: $judged,
            attritionStopped: $stopped,
            attritionRate: $judged === 0 ? null : round($stopped / $judged, 2),
            stoppedAfterDays: $stoppedAfterDays,
            demandActivities: (int) $activities->activities,
            demandActivityPeopleReached: (int) $activities->people,
            demandSmsSent: (int) $sms->messages,
            demandSmsPeopleReached: (int) $sms->people,
            screenings: $usage->screenings,
            peopleScreened: $usage->uniqueCustomersScreened,
            peopleByOutcome: $this->peopleByOutcome($from, $end, $regionId),
            peopleWhoBought: $this->usage->inRegion(Sale::query(), $regionId)->whereBetween('sold_at', [$from, $end])->distinct()->count('customer_id'),
            firstPairSales: $usage->firstPairSales,
            secondPairSales: $usage->secondPairSales,
            referralsMade: (int) $referrals->made,
            referralsCompleted: (int) $referrals->completed,
        );
    }

    /**
     * Q-24: a delivery point is a distributor who can sell: an active account, trained (A-04)
     * by the period's last day. Each distributor sells from their own community, so one
     * distributor is one point. The status is the account's status now: there's no history.
     */
    private function openDeliveryPoints(CarbonImmutable $end, ?int $regionId): int
    {
        return $this->distributorsInRegion($regionId)
            ->where('trained_on', '<=', $end->toDateString())
            ->whereHas('profile', fn (Builder $profile) => $profile->where('status', ProfileStatus::Active))
            ->count();
    }

    /**
     * Q-24: of the distributors trained at least `$days` days before the period's last day, how
     * many have stopped: their account is deactivated, or they screened no one in the `$days`
     * days ending on it. One trained who never screened has stopped too.
     *
     * @return array{int, int} judged, stopped
     */
    private function hubAttrition(CarbonImmutable $end, ?int $regionId, int $days): array
    {
        $windowStart = $end->subDays($days - 1)->startOfDay();
        $judged = $this->distributorsInRegion($regionId)->where('trained_on', '<=', $end->subDays($days)->toDateString());

        $stopped = (clone $judged)->where(fn (Builder $query) => $query
            ->whereHas('profile', fn (Builder $profile) => $profile->where('status', ProfileStatus::Deactivated))
            ->orWhereNotExists(fn (QueryBuilder $screenings) => $screenings->from('screenings')
                ->whereColumn('screenings.distributor_id', 'distributors.profile_id')
                ->whereBetween('started_at', [$windowStart, $end])));

        return [$judged->count(), $stopped->count()];
    }

    /**
     * A-37: outreach held in the period and the people it reached, an estimate from whoever
     * logged it. With a region, only outreach logged in that region.
     *
     * @return object{activities: int|string, people: int|string}
     */
    private function demandActivities(CarbonImmutable $from, CarbonImmutable $end, ?int $regionId): object
    {
        return DemandActivity::query()
            ->whereBetween('held_on', [$from->toDateString(), $end->toDateString()])
            ->when($regionId !== null, fn (Builder $query) => $query->where('region_id', $regionId))
            ->toBase()
            ->selectRaw('count(*) as activities, coalesce(sum(people_reached), 0) as people')
            ->first();
    }

    /**
     * Q-24: demand-building SMS the provider accepted (`sent`; we get no delivery reports) in
     * the period, and the different customers they went to. With a region, only customers of
     * its distributors.
     *
     * @return object{messages: int|string, people: int|string}
     */
    private function demandSms(CarbonImmutable $from, CarbonImmutable $end, ?int $regionId): object
    {
        return SmsMessage::query()
            ->where('status', SmsStatus::Sent)
            ->where('recipient_type', SmsRecipientType::Customer)
            ->whereIn('template', (array) config('metrics.dprize.demand_sms_templates'))
            ->whereBetween('sent_at', [$from, $end])
            // recipient_id is a string column, so the customer ids are cast to compare on Postgres.
            ->when($regionId !== null, fn (Builder $query) => $query->whereIn(
                'recipient_id',
                $this->usage->inRegion(Customer::query(), $regionId)->selectRaw('cast(id as varchar(20))'),
            ))
            ->toBase()
            ->selectRaw('count(*) as messages, count(distinct recipient_id) as people')
            ->first();
    }

    /**
     * Each person screened in the period once, by the server's outcome (S-69) of their latest
     * screening in it, never the phone's provisional one. Screenings stored before server
     * scoring have no outcome and count as `not_scored`.
     *
     * @return array{buy: int, refer: int, blocked: int, no_correction_needed: int, incomplete: int, not_scored: int}
     */
    private function peopleByOutcome(CarbonImmutable $from, CarbonImmutable $end, ?int $regionId): array
    {
        $ranked = $this->usage->inRegion(Screening::query(), $regionId)
            ->whereBetween('started_at', [$from, $end])
            ->toBase()
            ->selectRaw('outcome, row_number() over (partition by customer_id order by started_at desc, id desc) as recency');

        $counted = DB::query()->fromSub($ranked, 'ranked')
            ->where('recency', 1)
            ->selectRaw('outcome, count(*) as people')
            ->groupBy('outcome')
            ->get();

        $people = ['not_scored' => 0];
        foreach (ScreeningOutcome::cases() as $outcome) {
            $people[strtolower($outcome->value)] = 0;
        }
        foreach ($counted as $row) {
            $key = $row->outcome === null ? 'not_scored' : strtolower((string) $row->outcome);
            $people[$key] = (int) $row->people;
        }

        return [
            'buy' => $people['buy'],
            'refer' => $people['refer'],
            'blocked' => $people['blocked'],
            'no_correction_needed' => $people['no_correction_needed'],
            'incomplete' => $people['incomplete'],
            'not_scored' => $people['not_scored'],
        ];
    }

    /**
     * Q-24: referrals raised in the period (A-45), and how many of those an admin has since
     * closed as completed. With a region, referrals from its distributors' screenings.
     *
     * @return object{made: int|string, completed: int|string|null}
     */
    private function referrals(CarbonImmutable $from, CarbonImmutable $end, ?int $regionId): object
    {
        return Referral::query()
            ->whereBetween('created_at', [$from, $end])
            ->when($regionId !== null, fn (Builder $query) => $query->whereIn(
                'screening_id',
                $this->usage->inRegion(Screening::query(), $regionId)->select('id'),
            ))
            ->toBase()
            ->selectRaw('count(*) as made, coalesce(sum(case when status = ? then 1 else 0 end), 0) as completed', [ReferralStatus::Completed->value])
            ->first();
    }

    /**
     * Distributors, with or without an active account, in the region when one is given.
     *
     * @return Builder<Distributor>
     */
    private function distributorsInRegion(?int $regionId): Builder
    {
        return Distributor::query()->when($regionId !== null, fn (Builder $query) => $query->where('region_id', $regionId));
    }
}

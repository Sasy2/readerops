<?php

namespace App\Metrics;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\Sale;
use App\Models\Screening;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Counts the usage metrics (A-29 to A-33) in the database, for whole days in Ghana time, which
 * is UTC all year. "Active" means the distributor screened at least one person, so activity is
 * judged by the work the server recorded, not by signing in.
 */
class UsageMetricsQuery
{
    /** A-29: the two activity windows, in days ending on the period's last day. */
    private const SHORT_WINDOW_DAYS = 7;

    private const LONG_WINDOW_DAYS = 30;

    /**
     * @param  CarbonImmutable  $from  first day of the period
     * @param  CarbonImmutable  $to  last day of the period, also the day the activity windows end
     * @param  int|null  $regionId  only distributors in this region, and their work
     */
    public function run(CarbonImmutable $from, CarbonImmutable $to, ?int $regionId): UsageMetrics
    {
        $from = $from->startOfDay();
        $end = $to->endOfDay();

        $byDay = $this->screeningsByDay($from, $end, $regionId);
        $screenings = array_sum(array_column($byDay, 'screenings'));
        $distributorDays = array_sum(array_column($byDay, 'distributors'));

        $activeLast30 = $this->activeDistributorIds($end->subDays(self::LONG_WINDOW_DAYS - 1)->startOfDay(), $end, $regionId);
        $activeBefore = $this->activeDistributorIds($end->subDays(2 * self::LONG_WINDOW_DAYS - 1)->startOfDay(), $end->subDays(self::LONG_WINDOW_DAYS), $regionId);
        $lost = count(array_diff($activeBefore, $activeLast30));

        $sales = $this->inRegion(Sale::query(), $regionId)
            ->whereBetween('sold_at', [$from, $end])
            ->selectRaw('second_pair, count(*) as total')
            ->groupBy('second_pair')
            ->pluck('total', 'second_pair');

        return new UsageMetrics(
            from: $from->toDateString(),
            to: $end->toDateString(),
            regionId: $regionId,
            registeredDistributors: $this->registeredDistributors($regionId),
            activeLast7Days: count($this->activeDistributorIds($end->subDays(self::SHORT_WINDOW_DAYS - 1)->startOfDay(), $end, $regionId)),
            activeLast30Days: count($activeLast30),
            screenings: $screenings,
            // A-30: screenings per distributor on the days they screened.
            screeningsPerDistributorPerDay: $distributorDays === 0 ? null : round($screenings / $distributorDays, 2),
            screeningsByDay: $byDay,
            uniqueCustomersScreened: $this->inRegion(Screening::query(), $regionId)->whereBetween('started_at', [$from, $end])->distinct()->count('customer_id'),
            customersRegistered: $this->inRegion(Customer::query(), $regionId)->whereBetween('created_at', [$from, $end])->count(),
            activeBefore: count($activeBefore),
            lostDistributors: $lost,
            attritionRate: $activeBefore === [] ? null : round($lost / count($activeBefore), 2),
            firstPairSales: (int) ($sales[0] ?? 0),
            secondPairSales: (int) ($sales[1] ?? 0),
        );
    }

    /**
     * Every day of the period with its screenings and how many distributors screened.
     *
     * @return list<array{date: string, screenings: int, distributors: int}>
     */
    private function screeningsByDay(CarbonImmutable $from, CarbonImmutable $end, ?int $regionId): array
    {
        $counted = $this->inRegion(Screening::query(), $regionId)
            ->whereBetween('started_at', [$from, $end])
            ->selectRaw('date(started_at) as day, count(*) as screenings, count(distinct distributor_id) as distributors')
            ->groupBy(DB::raw('date(started_at)'))
            ->get()
            ->keyBy(fn (Model $row): string => substr((string) $row->getAttribute('day'), 0, 10));

        $days = [];
        foreach (CarbonPeriod::create($from, '1 day', $end->startOfDay()) as $day) {
            $row = $counted->get($day->toDateString());
            $days[] = [
                'date' => $day->toDateString(),
                'screenings' => (int) ($row?->getAttribute('screenings') ?? 0),
                'distributors' => (int) ($row?->getAttribute('distributors') ?? 0),
            ];
        }

        return $days;
    }

    /**
     * A-29: distributors who screened at least one person between the two times.
     *
     * @return list<string>
     */
    private function activeDistributorIds(CarbonImmutable $from, CarbonImmutable $to, ?int $regionId): array
    {
        return $this->inRegion(Screening::query(), $regionId)
            ->whereBetween('started_at', [$from, $to])
            ->distinct()
            ->pluck('distributor_id')
            ->all();
    }

    /**
     * Distributor accounts that are active now, whether or not they have screened yet.
     */
    private function registeredDistributors(?int $regionId): int
    {
        return Profile::where('role', ProfileRole::Distributor)
            ->where('status', ProfileStatus::Active)
            ->when($regionId !== null, fn (Builder $query) => $query->whereHas('distributor', fn (Builder $distributor) => $distributor->where('region_id', $regionId)))
            ->count();
    }

    /**
     * Only rows whose distributor is in the region, when one is given. Public so other metric
     * views (App\Metrics\DPrizeMetricsQuery) filter by region the same way.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query  a table with a distributor_id column
     * @return Builder<TModel>
     */
    public function inRegion(Builder $query, ?int $regionId): Builder
    {
        return $query->when($regionId !== null, fn (Builder $query) => $query->whereIn(
            'distributor_id',
            DB::table('distributors')->select('profile_id')->where('region_id', $regionId),
        ));
    }
}

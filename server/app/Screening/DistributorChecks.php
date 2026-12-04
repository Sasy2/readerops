<?php

namespace App\Screening;

use App\Enums\QualityFlagType;
use App\Enums\ScreeningOutcome;
use App\Models\Customer;
use App\Models\QualityFlag;
use App\Models\Screening;
use Carbon\CarbonInterface;

/**
 * Patterns across a distributor's records that one screening can't show (A-39, A-40, A-42).
 * Run hourly by `php artisan integrity:check-distributors`. Each flag is raised at most once
 * a day per distributor, so a pattern that lasts is not repeated every hour.
 */
class DistributorChecks
{
    /**
     * Runs every check as of `$now` and returns how many flags were raised.
     */
    public function run(CarbonInterface $now): int
    {
        return $this->registrations($now) + $this->sharedDevices($now) + $this->abandonRate($now);
    }

    /**
     * A-39: more customers registered in the past hour than anyone could screen properly.
     */
    private function registrations(CarbonInterface $now): int
    {
        $max = (int) config('integrity.max_registrations_per_hour');
        $from = $now->copy()->subHour();

        $counts = Customer::where('created_at', '>=', $from)->where('created_at', '<', $now)
            ->selectRaw('distributor_id, count(*) as registrations')
            ->groupBy('distributor_id')
            ->havingRaw('count(*) > ?', [$max])
            ->pluck('registrations', 'distributor_id');

        $raised = 0;
        foreach ($counts as $distributorId => $count) {
            $raised += $this->raiseOncePerDay((string) $distributorId, QualityFlagType::TooManyRegistrations, $now, [
                'registrations' => (int) $count, 'max_per_hour' => $max, 'from' => $from->toIso8601String(),
            ]);
        }

        return $raised;
    }

    /**
     * A-40: one phone screening for several distributors. A phone is known by the calibration
     * it saved (S-04): the same calibration time, pixels per mm, user agent and screen size.
     * Two phones of the same model share a user agent, never a calibration time.
     */
    private function sharedDevices(CarbonInterface $now): int
    {
        $since = $now->copy()->subDays((int) config('integrity.shared_device_days'));

        $distributorsByDevice = [];
        Screening::where('created_at', '>=', $since)->whereNotNull('calibration')
            ->select(['id', 'distributor_id', 'calibration'])
            ->chunkById(500, function ($screenings) use (&$distributorsByDevice): void {
                foreach ($screenings as $screening) {
                    // Without a calibration time the phone can't be told apart from others of its model.
                    if (! isset($screening->calibration['calibrated_at'])) {
                        continue;
                    }
                    $distributorsByDevice[$this->deviceKey($screening->calibration)][$screening->distributor_id] = true;
                }
            });

        $raised = 0;
        foreach ($distributorsByDevice as $distributors) {
            $ids = array_keys($distributors);
            if (count($ids) < 2) {
                continue;
            }
            foreach ($ids as $id) {
                $raised += $this->raiseOncePerDay((string) $id, QualityFlagType::SharedDevice, $now, [
                    'other_distributor_ids' => array_values(array_diff($ids, [$id])),
                ]);
            }
        }

        return $raised;
    }

    /**
     * A-42: too many of a distributor's recent screenings ended INCOMPLETE.
     */
    private function abandonRate(CarbonInterface $now): int
    {
        ['days' => $days, 'min_screenings' => $minScreenings, 'max_rate' => $maxRate] = config('integrity.abandon');

        $totals = Screening::where('created_at', '>=', $now->copy()->subDays((int) $days))
            ->whereNotNull('outcome')
            ->selectRaw('distributor_id, count(*) as screenings, sum(case when outcome = ? then 1 else 0 end) as incomplete', [ScreeningOutcome::Incomplete->value])
            ->groupBy('distributor_id')
            ->get();

        $raised = 0;
        foreach ($totals as $total) {
            $screenings = (int) $total->getAttribute('screenings');
            $incomplete = (int) $total->getAttribute('incomplete');
            if ($screenings < (int) $minScreenings || $incomplete / $screenings <= (float) $maxRate) {
                continue;
            }
            $raised += $this->raiseOncePerDay((string) $total->distributor_id, QualityFlagType::HighAbandonRate, $now, [
                'screenings' => $screenings, 'incomplete' => $incomplete,
                'rate' => round($incomplete / $screenings, 2), 'max_rate' => (float) $maxRate, 'days' => (int) $days,
            ]);
        }

        return $raised;
    }

    /**
     * @param  array<string, mixed>  $calibration
     */
    private function deviceKey(array $calibration): string
    {
        return implode('|', [
            $calibration['calibrated_at'], $calibration['px_per_mm'] ?? '', $calibration['user_agent'] ?? '',
            $calibration['screen_width'] ?? '', $calibration['screen_height'] ?? '',
        ]);
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return int 1 when raised, 0 when this flag was already raised for them today
     */
    private function raiseOncePerDay(string $distributorId, QualityFlagType $type, CarbonInterface $now, array $detail): int
    {
        $alreadyToday = QualityFlag::where('distributor_id', $distributorId)->where('type', $type)
            ->where('created_at', '>=', $now->copy()->startOfDay())
            ->exists();
        if ($alreadyToday) {
            return 0;
        }

        QualityFlag::create(['distributor_id' => $distributorId, 'type' => $type, 'detail' => $detail]);

        return 1;
    }
}

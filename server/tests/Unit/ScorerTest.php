<?php

namespace Tests\Unit;

use App\Enums\ScreeningOutcome;
use App\Screening\Scorer;
use App\Screening\ScreeningScore;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Concerns\ProtocolV1;

/**
 * S-101 to S-105, S-26, S-78: the gates in order, the distance check per eye, the fit check,
 * and the final outcome, with the v1.0.0 protocol. Each test starts from a screening that
 * ends in BUY and changes one thing.
 */
class ScorerTest extends TestCase
{
    use ProtocolV1;

    /** A 50-year-old on the screening day (2026-12-06). */
    private const BORN_50_YEARS_AGO = '1976-06-01';

    private int $sequence = 0;

    public function test_a_screening_that_passes_every_gate_with_a_confirmed_fit_is_buy(): void
    {
        $score = $this->score($this->screening());

        $this->assertOutcome(ScreeningOutcome::Buy, 'fit_confirmed', $score);
        $this->assertSame(1.5, $score->fitPower);
        $this->assertSame(9, $score->acuity?->smallestPassedIndex);
    }

    public function test_under_18_is_blocked_before_any_other_gate(): void
    {
        $screening = $this->screening(redFlag: true, distancePasses: false);

        $this->assertOutcome(ScreeningOutcome::Blocked, 'under_18', $this->score($screening, '2009-01-01'));
    }

    public function test_18_on_the_day_is_not_blocked(): void
    {
        // Turns 18 on the screening day: past the under-18 gate, then under the minimum age.
        $this->assertOutcome(ScreeningOutcome::Refer, 'below_min_age', $this->score($this->screening(), '2008-12-06'));
    }

    public function test_under_the_minimum_age_is_referred_before_the_red_flags(): void
    {
        // 34, one day before turning 35.
        $this->assertOutcome(ScreeningOutcome::Refer, 'below_min_age', $this->score($this->screening(redFlag: true), '1991-12-07'));
        $this->assertOutcome(ScreeningOutcome::Buy, 'fit_confirmed', $this->score($this->screening(), '1991-12-06'));
    }

    public function test_a_red_flag_refers_before_the_distance_check(): void
    {
        $this->assertOutcome(ScreeningOutcome::Refer, 'red_flag', $this->score($this->screening(redFlag: true, distancePasses: false)));
    }

    public function test_unanswered_red_flag_questions_are_incomplete(): void
    {
        $screening = $this->screening();
        $screening['red_flag_answers'] = array_slice($screening['red_flag_answers'], 0, 3);

        $this->assertOutcome(ScreeningOutcome::Incomplete, 'red_flags_unanswered', $this->score($screening));
    }

    public function test_a_failed_distance_check_refers(): void
    {
        $this->assertOutcome(ScreeningOutcome::Refer, 'distance_va', $this->score($this->screening(distancePasses: false)));
    }

    public function test_a_pinhole_retry_that_passes_lets_the_screening_go_on(): void
    {
        // S-35: failed with eyes open, passed through the pinhole card.
        $screening = $this->screening(distancePasses: false);
        $screening['symbols'] = [...$this->symbolRun('distance', correct: 5, extra: ['pinhole' => true]), ...$screening['symbols']];

        $this->assertOutcome(ScreeningOutcome::Buy, 'fit_confirmed', $this->score($screening));
    }

    public function test_a_failed_pinhole_retry_refers(): void
    {
        $screening = $this->screening(distancePasses: false);
        $screening['symbols'] = [...$this->symbolRun('distance', correct: 1, extra: ['pinhole' => true]), ...$screening['symbols']];

        $this->assertOutcome(ScreeningOutcome::Refer, 'distance_va', $this->score($screening));
    }

    public function test_the_distance_check_is_judged_per_eye(): void
    {
        // S-102: one eye passing does not pass the other.
        $screening = $this->screening();
        $screening['symbols'] = [
            ...$this->symbolRun('distance', correct: 5, extra: ['eye' => 'left']),
            ...$this->symbolRun('distance', correct: 2, extra: ['eye' => 'right']),
            ...$this->withoutPhase($screening['symbols'], 'distance'),
        ];

        $this->assertOutcome(ScreeningOutcome::Refer, 'distance_va', $this->score($screening));
    }

    public function test_a_missing_or_unfinished_distance_check_is_incomplete(): void
    {
        $screening = $this->screening();
        $screening['symbols'] = $this->withoutPhase($screening['symbols'], 'distance');
        $this->assertOutcome(ScreeningOutcome::Incomplete, 'distance_incomplete', $this->score($screening));

        $screening['symbols'] = [...array_slice($this->symbolRun('distance', correct: 3), 0, 3), ...$screening['symbols']];
        $this->assertOutcome(ScreeningOutcome::Incomplete, 'distance_incomplete', $this->score($screening));
    }

    public function test_not_impaired_needs_no_correction(): void
    {
        $screening = $this->screening(nearPass: [4, 5, 6, 7, 8, 9, 10], nearFail: [11]);
        $screening['fit_attempts'] = [];
        $screening['symbols'] = $this->withoutPhase($screening['symbols'], 'fit');

        $this->assertOutcome(ScreeningOutcome::NoCorrectionNeeded, 'not_impaired', $this->score($screening));
    }

    public function test_no_near_level_passed_refers(): void
    {
        $screening = $this->screening(nearPass: [], nearFail: [4, 3, 2, 1, 0]);

        $this->assertOutcome(ScreeningOutcome::Refer, 'no_level_passed', $this->score($screening));
    }

    public function test_an_unfinished_ladder_is_incomplete(): void
    {
        $screening = $this->screening(nearPass: [], nearFail: [4, 3]);

        $this->assertOutcome(ScreeningOutcome::Incomplete, 'incomplete_level', $this->score($screening));
    }

    public function test_an_age_outside_the_age_table_is_referred(): void
    {
        // S-78: 121 is in no row, so there is no starting power.
        $this->assertOutcome(ScreeningOutcome::Refer, 'outside_age_table', $this->score($this->screening(), '1905-01-01'));
    }

    public function test_the_fit_needs_clear_reading_at_the_string(): void
    {
        // S-82, S-86: read 5 of 5 at +1.50 but clearer closer; +1.00 read and clear at the string.
        $screening = $this->screening(fit: [[1.5, 5, 'closer'], [1.0, 4, 'at']]);

        $score = $this->score($screening);

        $this->assertOutcome(ScreeningOutcome::Buy, 'fit_confirmed', $score);
        $this->assertSame(1.0, $score->fitPower);
    }

    public function test_the_fit_needs_the_pass_mark(): void
    {
        // Clear at the string, but only 2 of 5 read.
        $this->assertOutcome(ScreeningOutcome::Refer, 'no_fit', $this->score($this->screening(fit: [[1.5, 2, 'at']])));
    }

    public function test_finished_tries_with_no_fit_refer(): void
    {
        // S-87
        $screening = $this->screening(fit: [[1.5, 5, 'farther'], [2.0, 5, 'farther'], [2.5, 1, 'at']]);

        $this->assertOutcome(ScreeningOutcome::Refer, 'no_fit', $this->score($screening));
    }

    public function test_a_power_outside_the_protocol_range_is_not_a_fit(): void
    {
        $this->assertOutcome(ScreeningOutcome::Refer, 'no_fit', $this->score($this->screening(fit: [[3.5, 5, 'at']])));
    }

    public function test_no_finished_fit_is_incomplete_not_buy(): void
    {
        // S-88 walk-away: the power was not in stock, so nothing was fitted. S-104: no BUY.
        $this->assertOutcome(ScreeningOutcome::Incomplete, 'walk_away', $this->score($this->screening(fit: [])));

        $screening = $this->screening(fit: [[1.5, 5, 'at']]);
        $screening['symbols'] = array_slice($screening['symbols'], 0, -2);
        $this->assertOutcome(ScreeningOutcome::Incomplete, 'walk_away', $this->score($screening));
    }

    public function test_fit_symbols_at_another_level_do_not_count(): void
    {
        $screening = $this->screening(fit: []);
        $screening['symbols'] = [...$screening['symbols'], ...$this->symbolRun('fit', correct: 5, levelIndex: 11, extra: ['lens_power' => 1.5])];
        $screening['fit_attempts'] = [['power' => 1.5, 'clarity' => 'at']];

        $this->assertOutcome(ScreeningOutcome::Incomplete, 'walk_away', $this->score($screening));
    }

    public function test_the_phones_own_outcome_is_never_used(): void
    {
        // S-105: the phone said BUY; the server sees a red flag.
        $screening = [...$this->screening(redFlag: true), 'provisional' => ['outcome' => 'BUY', 'reason' => 'fit_confirmed']];

        $this->assertOutcome(ScreeningOutcome::Refer, 'red_flag', $this->score($screening));
    }

    private function assertOutcome(ScreeningOutcome $outcome, string $reason, ScreeningScore $score): void
    {
        $this->assertSame([$outcome, $reason], [$score->outcome, $score->reason]);
    }

    /**
     * @param  array<string, mixed>  $screening
     */
    private function score(array $screening, string $dateOfBirth = self::BORN_50_YEARS_AGO): ScreeningScore
    {
        return (new Scorer)->score($screening, new DateTimeImmutable($dateOfBirth), self::scoringRulesV1());
    }

    /**
     * A screening body as POST /api/distributor/screenings receives it. By default: no red
     * flags, distance passed with eyes open, near passed down to N8 (impaired) and failed at
     * N6, and +1.50 read 5 of 5 and clear at the string.
     *
     * @param  list<int>  $nearPass
     * @param  list<int>  $nearFail
     * @param  list<array{float, int, string}>  $fit  [power, correct of 5, clarity] per try
     * @return array<string, mixed>
     */
    private function screening(
        bool $redFlag = false,
        bool $distancePasses = true,
        array $nearPass = [4, 5, 6, 7, 8, 9],
        array $nearFail = [10],
        array $fit = [[1.5, 5, 'at']],
    ): array {
        $symbols = $this->symbolRun('distance', correct: $distancePasses ? 5 : 2);
        foreach ($nearPass as $level) {
            $symbols = [...$symbols, ...$this->symbolRun('near', correct: 5, levelIndex: $level)];
        }
        foreach ($nearFail as $level) {
            $symbols = [...$symbols, ...$this->symbolRun('near', correct: 1, levelIndex: $level)];
        }
        foreach ($fit as [$power, $correct]) {
            $symbols = [...$symbols, ...$this->symbolRun('fit', correct: $correct, levelIndex: 8, extra: ['lens_power' => $power])];
        }

        $answers = array_map(fn (int $i): array => ['question' => "Question $i", 'answer' => false], range(1, 5));
        if ($redFlag) {
            $answers[1]['answer'] = true;
        }

        return [
            'started_at' => '2026-12-06T10:00:00Z',
            'calibration' => ['px_per_mm' => 3.78, 'dpr' => 3],
            'red_flag_answers' => $answers,
            'symbols' => $symbols,
            'fit_attempts' => array_map(fn (array $try): array => ['power' => $try[0], 'clarity' => $try[2]], $fit),
        ];
    }

    /**
     * Five symbols of one phase; the first `$correct` answered right, the rest not seen.
     *
     * @param  array<string, mixed>  $extra
     * @return list<array<string, mixed>>
     */
    private function symbolRun(string $phase, int $correct, int $levelIndex = 0, array $extra = []): array
    {
        $symbols = [];
        for ($i = 0; $i < 5; $i++) {
            $symbols[] = [
                'sequence' => ++$this->sequence,
                'phase' => $phase,
                'level_index' => $levelIndex,
                'eye' => 'both',
                'pinhole' => false,
                'lens_power' => null,
                'shown' => 'up',
                'answered' => $i < $correct ? 'up' : null,
                ...$extra,
            ];
        }

        return $symbols;
    }

    /**
     * @param  list<array<string, mixed>>  $symbols
     * @return list<array<string, mixed>>
     */
    private function withoutPhase(array $symbols, string $phase): array
    {
        return array_values(array_filter($symbols, fn (array $symbol): bool => $symbol['phase'] !== $phase));
    }
}

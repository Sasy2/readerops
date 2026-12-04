<?php

namespace Tests\Unit;

use App\Enums\QualityFlagType;
use App\Enums\ScreeningOutcome;
use App\Screening\AcuityFinding;
use App\Screening\AcuityResult;
use App\Screening\IntegrityChecks;
use App\Screening\ScreeningScore;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Concerns\ProtocolV1;

/**
 * S-108 to S-116, A-43: one test per integrity flag, with the v1.0.0 thresholds. Each test
 * starts from a clean screening that raises no flag and changes one thing.
 */
class IntegrityChecksTest extends TestCase
{
    use ProtocolV1;

    /** 50 on the screening day: the age table's starting power is +1.50. */
    private const BORN = '1976-06-01';

    public function test_a_clean_screening_raises_no_flag(): void
    {
        $this->assertSame([], $this->check($this->screening()));
    }

    public function test_too_fast(): void
    {
        // A-11: 15 s, under the 20 s minimum, for a screening that reached the near test.
        $flags = $this->check([...$this->screening(), 'ended_at' => '2026-12-06T10:00:15Z']);

        $this->assertFlag(QualityFlagType::TooFast, ['duration_ms' => 15000, 'min_screening_ms' => 20000], $flags);
    }

    public function test_a_short_screening_that_ended_at_a_gate_is_not_too_fast(): void
    {
        $gateOnly = new ScreeningScore(ScreeningOutcome::Blocked, 'under_18');

        $this->assertSame([], $this->check([...$this->screening(), 'ended_at' => '2026-12-06T10:00:15Z'], $gateOnly));
    }

    public function test_trial_too_fast(): void
    {
        // A-80: two answers under 300 ms. A symbol not seen is not an answer.
        $screening = $this->screening();
        $screening['symbols'][0]['response_ms'] = 120;
        $screening['symbols'][1]['response_ms'] = 299;
        $screening['symbols'][2] = [...$screening['symbols'][2], 'response_ms' => 50, 'answered' => null];

        $this->assertFlag(QualityFlagType::TrialTooFast, ['count' => 2, 'min_answer_ms' => 300], $this->check($screening));
    }

    public function test_uncalibrated(): void
    {
        $this->assertFlag(QualityFlagType::Uncalibrated, null, $this->check([...$this->screening(), 'calibration' => null]));
    }

    public function test_implausible_calibration(): void
    {
        // A-82: 30 px per mm is outside 2 to 25.
        $screening = $this->screening();
        $screening['calibration']['px_per_mm'] = 30;

        $this->assertFlag(QualityFlagType::ImplausibleCalibration, ['px_per_mm' => 30.0, 'min' => 2.0, 'max' => 25.0], $this->check($screening));
    }

    public function test_old_calibration(): void
    {
        // A-43: calibrated 45 days before the screening, more than 30.
        $screening = $this->screening();
        $screening['calibration']['calibrated_at'] = '2026-10-22T10:00:00Z';

        $this->assertFlag(QualityFlagType::OldCalibration, ['age_days' => 45, 'max_age_days' => 30], $this->check($screening));
    }

    public function test_lighting_out_of_range(): void
    {
        // S-15: too dark. No reading at all (no sensor) is not flagged.
        $this->assertFlag(QualityFlagType::LightingOutOfRange, ['lux' => 20, 'min' => 50, 'max' => 2000], $this->check([...$this->screening(), 'ambient_lux' => 20]));
        $this->assertSame([], $this->check([...$this->screening(), 'ambient_lux' => null]));
    }

    public function test_no_distance_aid(): void
    {
        // S-28: the near string was not confirmed, and the near test ran.
        $this->assertFlag(QualityFlagType::NoDistanceAid, ['checks' => ['near']], $this->check([...$this->screening(), 'near_string_confirmed' => false]));
    }

    public function test_an_unconfirmed_string_for_a_check_that_never_ran_is_not_flagged(): void
    {
        $screening = [...$this->screening(), 'distance_string_confirmed' => false];
        $screening['symbols'] = array_values(array_filter($screening['symbols'], fn (array $symbol): bool => $symbol['phase'] !== 'distance'));

        $this->assertSame([], $this->check($screening));
    }

    public function test_below_render_floor(): void
    {
        // A-75: one symbol drawn 2.5 px thick, under the 3 px floor.
        $screening = $this->screening();
        $screening['symbols'][3]['stroke_device_px'] = 2.5;

        $this->assertFlag(QualityFlagType::BelowRenderFloor, ['count' => 1, 'min_stroke_px' => 3.0], $this->check($screening));
    }

    public function test_repeated_pattern(): void
    {
        // Ten near answers cycling up, right, up, right… whatever was shown.
        $screening = $this->screening(nearAnswers: ['up', 'right', 'up', 'right', 'up', 'right', 'up', 'right', 'up', 'right']);

        $this->assertFlag(QualityFlagType::RepeatedPattern, ['pattern' => ['up', 'right'], 'answers' => 10], $this->check($screening));
    }

    public function test_answers_that_all_match_what_was_shown_are_not_a_pattern(): void
    {
        // Every symbol was shown "up" and read correctly: the answers follow the symbols.
        $this->assertSame([], $this->check($this->screening(nearAnswers: array_fill(0, 12, 'up'))));
    }

    public function test_too_few_answers_are_not_a_pattern(): void
    {
        $this->assertSame([], $this->check($this->screening(nearAnswers: array_fill(0, 9, 'up'))));
    }

    public function test_power_mismatch_with_the_age_table(): void
    {
        // S-77: a 50-year-old starts at +1.50, but the phone recommended +2.00.
        $flags = $this->check([...$this->screening(), 'recommended_power' => 2.0]);

        $this->assertFlag(QualityFlagType::PowerMismatch, ['recommended_power' => 2.0, 'age_table_power' => 1.5], $flags);
    }

    public function test_power_mismatch_with_the_confirmed_fit(): void
    {
        // The fit confirmed +1.50, but the phone says +2.50 was chosen.
        $flags = $this->check([...$this->screening(), 'chosen_power' => 2.5]);

        $this->assertFlag(QualityFlagType::PowerMismatch, ['chosen_power' => 2.5, 'fit_power' => 1.5], $flags);
    }

    public function test_several_flags_are_raised_together(): void
    {
        $flags = $this->check([...$this->screening(), 'calibration' => null, 'ambient_lux' => 5000]);

        $this->assertSame([QualityFlagType::Uncalibrated, QualityFlagType::LightingOutOfRange], array_column($flags, 'type'));
    }

    /**
     * @param  array<string, mixed>|null  $detail
     * @param  list<array{type: QualityFlagType, detail: array<string, mixed>|null}>  $flags
     */
    private function assertFlag(QualityFlagType $type, ?array $detail, array $flags): void
    {
        $this->assertEquals([['type' => $type, 'detail' => $detail]], $flags);
    }

    /**
     * @param  array<string, mixed>  $screening
     * @return list<array{type: QualityFlagType, detail: array<string, mixed>|null}>
     */
    private function check(array $screening, ?ScreeningScore $score = null): array
    {
        $score ??= new ScreeningScore(ScreeningOutcome::Buy, 'fit_confirmed', new AcuityResult(AcuityFinding::Impaired, 9, []), 1.5);

        return (new IntegrityChecks)->check($screening, $score, new DateTimeImmutable(self::BORN), self::integrityRulesV1());
    }

    /**
     * A screening that raises no flag: 3 minutes, calibrated a week before on a plausible
     * phone, normal light, both strings confirmed, answers that vary, powers that match.
     *
     * @param  list<string>|null  $nearAnswers
     * @return array<string, mixed>
     */
    private function screening(?array $nearAnswers = null): array
    {
        $nearAnswers ??= ['up', 'down', 'left', 'up', 'right', 'right', 'down', 'up', 'left', 'left'];
        $symbols = [];
        foreach (['up', 'left', 'down', 'right', 'up'] as $shown) {
            $symbols[] = $this->symbol(count($symbols) + 1, 'distance', $shown, $shown);
        }
        foreach ($nearAnswers as $answer) {
            $symbols[] = $this->symbol(count($symbols) + 1, 'near', 'up', $answer);
        }

        return [
            'started_at' => '2026-12-06T10:00:00Z',
            'ended_at' => '2026-12-06T10:03:00Z',
            'calibration' => ['px_per_mm' => 3.78, 'dpr' => 3, 'calibrated_at' => '2026-11-29T10:00:00Z'],
            'ambient_lux' => 320,
            'distance_string_confirmed' => true,
            'near_string_confirmed' => true,
            'symbols' => $symbols,
            'recommended_power' => 1.5,
            'chosen_power' => 1.5,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function symbol(int $sequence, string $phase, string $shown, ?string $answered): array
    {
        return [
            'sequence' => $sequence, 'phase' => $phase, 'level_index' => 4, 'shown' => $shown, 'answered' => $answered,
            'response_ms' => 1500, 'stroke_device_px' => 9.2,
        ];
    }
}

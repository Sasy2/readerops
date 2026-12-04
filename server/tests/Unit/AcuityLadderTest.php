<?php

namespace Tests\Unit;

use App\Enums\ScreeningOutcome;
use App\Screening\AcuityFinding;
use App\Screening\AcuityLadder;
use App\Screening\AcuityResult;
use App\Screening\AcuityRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * S-94 to S-100: the near acuity ladder, scored from raw symbols with the v1.0.0 protocol
 * (the same numbers as apps/distributor/src/screening/protocol.ts): 5 symbols a level, 3 to
 * pass, impaired when worse than logMAR 0.27 (N6), viewed at 400 mm, render floor 3 px.
 */
class AcuityLadderTest extends TestCase
{
    /** A typical phone: N8 (index 9) draws above the 3 px floor, N6 (index 10) does not. */
    private const ORDINARY_PHONE = ['px_per_mm' => 3.78, 'dpr' => 3];

    /** A sharp screen that draws every level above the floor. */
    private const SHARP_PHONE = ['px_per_mm' => 10, 'dpr' => 3];

    private AcuityRules $rules;

    private int $sequence = 0;

    protected function setUp(): void
    {
        $this->rules = new AcuityRules(
            ladder: [
                ['n' => 'N64', 'logmar' => 1.3], ['n' => 'N50.4', 'logmar' => 1.19],
                ['n' => 'N40', 'logmar' => 1.09], ['n' => 'N32', 'logmar' => 1.0],
                ['n' => 'N25.6', 'logmar' => 0.9], ['n' => 'N20', 'logmar' => 0.79],
                ['n' => 'N16', 'logmar' => 0.7], ['n' => 'N12.8', 'logmar' => 0.6],
                ['n' => 'N10', 'logmar' => 0.49], ['n' => 'N8', 'logmar' => 0.4],
                ['n' => 'N6', 'logmar' => 0.27], ['n' => 'N3.2', 'logmar' => 0.0],
            ],
            symbolsPerLevel: 5,
            passMark: 3,
            impairmentLogmar: 0.27,
            nearDistanceMm: 400,
            minStrokePx: 3.0,
        );
    }

    public function test_correctness_is_recomputed_from_shown_and_answered(): void
    {
        // S-94: right, wrong direction, not seen (null), right, right: 3 correct.
        $symbols = [
            $this->symbol(4, 'up', 'up'),
            $this->symbol(4, 'left', 'right'),
            $this->symbol(4, 'down', null),
            $this->symbol(4, 'right', 'right'),
            $this->symbol(4, 'up', 'up'),
        ];

        $result = $this->score($symbols);

        $this->assertSame([['level_index' => 4, 'shown' => 5, 'correct' => 3, 'passed' => true]], $result->levels);
    }

    public function test_the_pass_mark_is_three_of_five(): void
    {
        $this->assertTrue($this->score($this->level(4, correct: 3))->levels[0]['passed']);
        $this->assertFalse($this->score($this->level(4, correct: 2))->levels[0]['passed']);
    }

    public function test_impaired_when_the_level_after_the_smallest_passed_is_failed(): void
    {
        // S-95, S-97: down from N25.6, passing to N8 (logMAR 0.4), failing N6.
        $result = $this->score($this->ladder(pass: [4, 5, 6, 7, 8, 9], fail: [10]));

        $this->assertSame(AcuityFinding::Impaired, $result->finding);
        $this->assertSame(9, $result->smallestPassedIndex);
        $this->assertNull($result->finding->outcome());
    }

    public function test_not_impaired_once_a_level_at_the_impairment_line_is_passed(): void
    {
        // S-98: N6 is logMAR 0.27, not worse than 0.27. N3.2 can't be drawn and doesn't matter.
        $result = $this->score($this->ladder(pass: [4, 5, 6, 7, 8, 9, 10]), self::ORDINARY_PHONE);

        $this->assertSame(AcuityFinding::NotImpaired, $result->finding);
        $this->assertSame(10, $result->smallestPassedIndex);
        $this->assertEquals(['outcome' => ScreeningOutcome::NoCorrectionNeeded, 'reason' => 'not_impaired'], $result->finding->outcome());
    }

    public function test_moving_up_after_a_failed_start_ends_at_the_first_pass(): void
    {
        // S-65: N25.6 and N32 failed, N40 passed. N32 (the next smaller) was failed: impaired.
        $result = $this->score($this->ladder(fail: [4, 3], pass: [2]));

        $this->assertSame(AcuityFinding::Impaired, $result->finding);
        $this->assertSame(2, $result->smallestPassedIndex);
    }

    public function test_no_level_passed_when_even_the_largest_is_failed(): void
    {
        // S-99
        $result = $this->score($this->ladder(fail: [4, 3, 2, 1, 0]));

        $this->assertSame(AcuityFinding::NoLevelPassed, $result->finding);
        $this->assertNull($result->smallestPassedIndex);
        $this->assertEquals(['outcome' => ScreeningOutcome::Refer, 'reason' => 'no_level_passed'], $result->finding->outcome());
    }

    public function test_a_ladder_that_stopped_before_the_largest_level_is_incomplete(): void
    {
        // Failed N25.6 and N32, then the screening ended: nobody knows if they read N40.
        $result = $this->score($this->ladder(fail: [4, 3]));

        $this->assertSame(AcuityFinding::IncompleteLevel, $result->finding);
        $this->assertEquals(['outcome' => ScreeningOutcome::Incomplete, 'reason' => 'incomplete_level'], $result->finding->outcome());
    }

    public function test_a_level_cut_short_is_incomplete(): void
    {
        // S-96: three of five symbols shown, all correct: still not a scored level.
        $symbols = [...$this->ladder(pass: [4]), ...array_slice($this->level(5, correct: 5), 0, 3)];

        $this->assertSame(AcuityFinding::IncompleteLevel, $this->score($symbols)->finding);
    }

    public function test_no_near_symbols_is_incomplete(): void
    {
        $this->assertSame(AcuityFinding::IncompleteLevel, $this->score([])->finding);
    }

    public function test_incomplete_render_when_the_next_level_cannot_be_drawn(): void
    {
        // S-100: passed N8 (still impaired range); this phone can't draw N6 above the floor.
        $result = $this->score($this->ladder(pass: [4, 5, 6, 7, 8, 9]), self::ORDINARY_PHONE);

        $this->assertSame(AcuityFinding::IncompleteRender, $result->finding);
        $this->assertSame(9, $result->smallestPassedIndex);
        $this->assertEquals(['outcome' => ScreeningOutcome::Incomplete, 'reason' => 'incomplete_render'], $result->finding->outcome());
    }

    public function test_stopping_when_the_next_level_could_be_drawn_is_incomplete_not_render(): void
    {
        // The sharp phone draws N6, so not showing it means the ladder stopped early.
        $result = $this->score($this->ladder(pass: [4, 5, 6, 7, 8, 9]), self::SHARP_PHONE);

        $this->assertSame(AcuityFinding::IncompleteLevel, $result->finding);
    }

    public function test_without_calibration_an_unshown_next_level_is_incomplete_render(): void
    {
        $result = $this->score($this->ladder(pass: [4, 5, 6, 7, 8, 9]), calibration: null);

        $this->assertSame(AcuityFinding::IncompleteRender, $result->finding);
    }

    public function test_the_render_floor_uses_the_phone_formula(): void
    {
        // S-53, S-58: N8 at 400 mm is 1.46 mm high, a 0.29 mm stroke: 3.31 px on the
        // ordinary phone (above 3). N6 is 1.08 mm high: 2.46 px (below 3).
        $this->assertFalse($this->rules->belowRenderFloor(9, 3.78, 3));
        $this->assertTrue($this->rules->belowRenderFloor(10, 3.78, 3));
        $this->assertFalse($this->rules->belowRenderFloor(11, 10, 3));
    }

    public function test_only_near_symbols_count_and_the_phone_order_does_not_matter(): void
    {
        $near = $this->ladder(pass: [4, 5, 6, 7, 8, 9], fail: [10]);
        $other = [
            ['sequence' => 900, 'phase' => 'practice', 'level_index' => 0, 'shown' => 'up', 'answered' => null],
            ['sequence' => 901, 'phase' => 'distance', 'level_index' => 11, 'shown' => 'up', 'answered' => 'up'],
            ['sequence' => 902, 'phase' => 'fit', 'level_index' => 11, 'shown' => 'up', 'answered' => 'up'],
        ];

        $result = $this->score([...$other, ...array_reverse($near)]);

        $this->assertSame(AcuityFinding::Impaired, $result->finding);
        $this->assertSame(9, $result->smallestPassedIndex);
    }

    public function test_symbols_beyond_the_level_count_are_not_scored(): void
    {
        // 2 of the first 5 correct, then 3 more correct ones: still a fail.
        $symbols = [...$this->level(4, correct: 2), ...$this->level(4, correct: 3)];

        $this->assertSame([['level_index' => 4, 'shown' => 5, 'correct' => 2, 'passed' => false]], $this->score($symbols)->levels);
    }

    public function test_a_level_the_protocol_does_not_have_is_incomplete(): void
    {
        $this->assertSame(AcuityFinding::IncompleteLevel, $this->score($this->ladder(pass: [4, 12]))->finding);
    }

    /**
     * @return array<string, array{AcuityFinding, ScreeningOutcome|null}>
     */
    public static function findingOutcomes(): array
    {
        return [
            'impaired goes to the fit check' => [AcuityFinding::Impaired, null],
            'not impaired' => [AcuityFinding::NotImpaired, ScreeningOutcome::NoCorrectionNeeded],
            'no level passed' => [AcuityFinding::NoLevelPassed, ScreeningOutcome::Refer],
            'incomplete level' => [AcuityFinding::IncompleteLevel, ScreeningOutcome::Incomplete],
            'incomplete render' => [AcuityFinding::IncompleteRender, ScreeningOutcome::Incomplete],
        ];
    }

    #[DataProvider('findingOutcomes')]
    public function test_each_finding_settles_its_outcome(AcuityFinding $finding, ?ScreeningOutcome $outcome): void
    {
        $this->assertSame($outcome, $finding->outcome()['outcome'] ?? null);
    }

    /**
     * @param  list<array<string, mixed>>  $symbols
     * @param  array{px_per_mm: float|int, dpr: float|int}|null  $calibration
     */
    private function score(array $symbols, ?array $calibration = self::ORDINARY_PHONE): AcuityResult
    {
        return (new AcuityLadder)->score($symbols, $calibration, $this->rules);
    }

    /**
     * Whole levels in the order given: each passed level 5 of 5 correct, each failed 1 of 5.
     *
     * @param  list<int>  $pass
     * @param  list<int>  $fail
     * @return list<array<string, mixed>>
     */
    private function ladder(array $pass = [], array $fail = []): array
    {
        $order = [...array_map(fn (int $index): array => [$index, 5], $pass), ...array_map(fn (int $index): array => [$index, 1], $fail)];
        // Levels are shown in the order the ladder walks: passes then fails, as listed.
        $symbols = [];
        foreach ($order as [$index, $correct]) {
            $symbols = [...$symbols, ...$this->level($index, $correct)];
        }

        return $symbols;
    }

    /**
     * One full level of 5 symbols, the first `$correct` answered right, the rest not seen.
     *
     * @return list<array<string, mixed>>
     */
    private function level(int $levelIndex, int $correct): array
    {
        $symbols = [];
        for ($i = 0; $i < 5; $i++) {
            $symbols[] = $this->symbol($levelIndex, 'up', $i < $correct ? 'up' : null);
        }

        return $symbols;
    }

    /**
     * @return array<string, mixed>
     */
    private function symbol(int $levelIndex, string $shown, ?string $answered): array
    {
        return ['sequence' => ++$this->sequence, 'phase' => 'near', 'level_index' => $levelIndex, 'shown' => $shown, 'answered' => $answered];
    }
}

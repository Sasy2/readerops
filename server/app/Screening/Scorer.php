<?php

namespace App\Screening;

use App\Enums\ScreeningOutcome;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Decides a screening's final outcome from the raw records alone (S-101 to S-105): BUY,
 * REFER, BLOCKED, NO_CORRECTION_NEEDED or INCOMPLETE. The phone's own outcome is never read;
 * the server's replaces it (S-105). Pure logic, so every gate and outcome has a unit test.
 */
class Scorer
{
    public function __construct(private AcuityLadder $ladder = new AcuityLadder) {}

    /**
     * S-101: the gates run in order and the first that stops the screening decides:
     * under 18, under the minimum age, a red flag, the distance check. Then the near ladder
     * (S-94 to S-100), the age table (S-78) and the fit check (S-103, S-104).
     *
     * @param  array{started_at: string, red_flag_answers: list<array{question: string, answer: bool}>, symbols: list<array<string, mixed>>, fit_attempts: list<array{power: float|int|string, clarity: string|null}>, calibration: array<string, mixed>|null}  $screening  the validated screening body
     */
    public function score(array $screening, DateTimeInterface $dateOfBirth, ScoringRules $rules): ScreeningScore
    {
        $age = self::ageOn($dateOfBirth, $screening['started_at']);

        // S-21, S-22: age gates, from the date of birth, never an age the phone worked out.
        if ($age < 18) {
            return new ScreeningScore(ScreeningOutcome::Blocked, 'under_18');
        }
        if ($age < $rules->minAge) {
            return new ScreeningScore(ScreeningOutcome::Refer, 'below_min_age');
        }

        // S-25, S-26: any Yes refers. Every question must be answered before the screening goes on.
        $answers = $screening['red_flag_answers'];
        if (in_array(true, array_column($answers, 'answer'), true)) {
            return new ScreeningScore(ScreeningOutcome::Refer, 'red_flag');
        }
        if (count($answers) < $rules->redFlagCount) {
            return new ScreeningScore(ScreeningOutcome::Incomplete, 'red_flags_unanswered');
        }

        $distance = $this->distanceCheck($screening['symbols'], $rules);
        if ($distance === false) {
            return new ScreeningScore(ScreeningOutcome::Refer, 'distance_va');
        }
        if ($distance === null) {
            return new ScreeningScore(ScreeningOutcome::Incomplete, 'distance_incomplete');
        }

        $acuity = $this->ladder->score($screening['symbols'], $screening['calibration'], $rules->acuity);
        $settled = $acuity->finding->outcome();
        if ($settled !== null) {
            return new ScreeningScore($settled['outcome'], $settled['reason'], $acuity);
        }

        // Impaired. S-78: with no starting power for this age, nobody can be fitted safely.
        if ($rules->startingPower($age) === null) {
            return new ScreeningScore(ScreeningOutcome::Refer, 'outside_age_table', $acuity);
        }

        return $this->fitOutcome($screening, $rules, $acuity);
    }

    /**
     * Whole years old on the screening day, from the date of birth (S-20).
     *
     * @param  string  $startedAt  ISO 8601, as the phone sent it
     */
    public static function ageOn(DateTimeInterface $dateOfBirth, string $startedAt): int
    {
        return $dateOfBirth->diff(new DateTimeImmutable($startedAt))->y;
    }

    /**
     * S-102: the distance check, per eye. An eye passes when one full run of symbols at the
     * check size (with or without the pinhole, S-35) reaches the pass mark.
     *
     * @param  list<array<string, mixed>>  $symbols
     * @return bool|null true when every eye passed, false when an eye failed every run it
     *                   finished, null when an eye has no finished run
     */
    private function distanceCheck(array $symbols, ScoringRules $rules): ?bool
    {
        $runs = [];
        foreach ($this->inOrder($symbols, 'distance') as $symbol) {
            $eye = $symbol['eye'] ?? 'both';
            $runs[$eye][$symbol['pinhole'] ? 'pinhole' : 'open'][] = $symbol;
        }
        if ($runs === []) {
            return null;
        }

        $verdict = true;
        foreach ($runs as $eyeRuns) {
            $finished = array_filter($eyeRuns, fn (array $run): bool => count($run) >= $rules->acuity->symbolsPerLevel);
            $passed = array_filter($finished, fn (array $run): bool => $this->passes($run, $rules));
            if ($passed !== []) {
                continue;
            }
            if ($finished === []) {
                $verdict = $verdict === false ? false : null;

                continue;
            }
            $verdict = false;
        }

        return $verdict;
    }

    /**
     * S-103, S-104: BUY only with a confirmed fit: one trial power in the protocol's range,
     * read at the fit-check level to the pass mark, and answered clear "at" the string.
     * Finished tries with none confirmed refer (no_fit, S-87). With no finished try the fit
     * never happened, e.g. the power was not in stock (walk_away, S-88): no sale can be
     * made against an unfitted screening, so it is INCOMPLETE, not BUY.
     *
     * @param  array{symbols: list<array<string, mixed>>, fit_attempts: list<array{power: float|int|string, clarity: string|null}>}  $screening
     */
    private function fitOutcome(array $screening, ScoringRules $rules, AcuityResult $acuity): ScreeningScore
    {
        $clarityByPower = [];
        foreach ($screening['fit_attempts'] as $attempt) {
            $clarityByPower[$this->powerKey($attempt['power'])] = $attempt['clarity'];
        }

        $tries = [];
        foreach ($this->inOrder($screening['symbols'], 'fit') as $symbol) {
            if ((int) $symbol['level_index'] === $rules->fitCheckLevelIndex && ($symbol['lens_power'] ?? null) !== null) {
                $tries[$this->powerKey($symbol['lens_power'])][] = $symbol;
            }
        }

        $finished = array_filter($tries, fn (array $run): bool => count($run) >= $rules->acuity->symbolsPerLevel);
        $confirmed = array_filter(array_keys($finished), fn (string $power): bool => (float) $power >= $rules->powerMin
            && (float) $power <= $rules->powerMax
            && $this->passes($finished[$power], $rules)
            && ($clarityByPower[$power] ?? null) === 'at');

        if ($confirmed !== []) {
            return new ScreeningScore(ScreeningOutcome::Buy, 'fit_confirmed', $acuity, (float) end($confirmed));
        }

        return $finished === []
            ? new ScreeningScore(ScreeningOutcome::Incomplete, 'walk_away', $acuity)
            : new ScreeningScore(ScreeningOutcome::Refer, 'no_fit', $acuity);
    }

    /**
     * S-94: the first `symbolsPerLevel` of a run reach the pass mark; a symbol not seen is wrong.
     *
     * @param  list<array<string, mixed>>  $run
     */
    private function passes(array $run, ScoringRules $rules): bool
    {
        $scored = array_slice($run, 0, $rules->acuity->symbolsPerLevel);
        $correct = count(array_filter($scored, fn (array $symbol): bool => $symbol['answered'] === $symbol['shown']));

        return $correct >= $rules->acuity->passMark;
    }

    /**
     * One phase's symbols in the order they were shown.
     *
     * @param  list<array<string, mixed>>  $symbols
     * @return list<array<string, mixed>>
     */
    private function inOrder(array $symbols, string $phase): array
    {
        $selected = array_values(array_filter($symbols, fn (array $symbol): bool => $symbol['phase'] === $phase));
        usort($selected, fn (array $a, array $b): int => $a['sequence'] <=> $b['sequence']);

        return $selected;
    }

    /**
     * Dioptres as a key, so 2, 2.0 and "2.00" are the same power.
     */
    private function powerKey(float|int|string $power): string
    {
        return number_format((float) $power, 2, '.', '');
    }
}

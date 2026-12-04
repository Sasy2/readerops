<?php

namespace App\Screening;

/**
 * Scores the near acuity ladder from the raw symbol records only (S-94 to S-100). Nothing the
 * phone worked out is used: not its correctness, its pass decisions, its logMAR values nor
 * where it says the ladder stopped (S-69). Pure logic, so every rule has a unit test.
 */
class AcuityLadder
{
    /**
     * @param  list<array{sequence: int, phase: string, level_index: int, shown: string, answered: string|null}>  $symbols  every symbol record of the screening
     * @param  array{px_per_mm: float|int, dpr: float|int}|null  $calibration  null when the phone was not calibrated
     */
    public function score(array $symbols, ?array $calibration, AcuityRules $rules): AcuityResult
    {
        $levels = $this->scoreLevels($symbols, $rules);
        $byIndex = array_column($levels, null, 'level_index');

        $result = fn (AcuityFinding $finding, ?int $smallest = null): AcuityResult => new AcuityResult($finding, $smallest, $levels);

        // S-96: a level counts only when all its symbols were shown; one cut short, or a level
        // the protocol doesn't have, can't be scored.
        foreach ($levels as $level) {
            if ($level['shown'] < $rules->symbolsPerLevel || ! isset($rules->ladder[$level['level_index']])) {
                return $result(AcuityFinding::IncompleteLevel);
            }
        }

        $passed = array_keys(array_filter($byIndex, fn (array $level): bool => $level['passed']));
        if ($passed === []) {
            // S-99: only a failed largest level means they could not read any; stopping before
            // it is an unfinished ladder.
            return isset($byIndex[0])
                ? $result(AcuityFinding::NoLevelPassed)
                : $result(AcuityFinding::IncompleteLevel);
        }

        // S-95: the result is the smallest symbol read, i.e. the highest ladder index passed.
        $smallest = max($passed);

        // S-98: already at or better than the impairment line, so smaller levels can't change it.
        if ($rules->ladder[$smallest]['logmar'] <= $rules->impairmentLogmar) {
            return $result(AcuityFinding::NotImpaired, $smallest);
        }

        // S-97: impaired only once the next smaller level was shown and failed, or there is none.
        $next = $smallest + 1;
        if (isset($byIndex[$next]) || ! isset($rules->ladder[$next])) {
            return $result(AcuityFinding::Impaired, $smallest);
        }

        // The next level was never shown. S-100: fine when the screen could not draw it sharply
        // (or, uncalibrated, nobody can tell); otherwise the ladder simply stopped early.
        $cannotDraw = $calibration === null
            || $rules->belowRenderFloor($next, (float) $calibration['px_per_mm'], (float) $calibration['dpr']);

        return $result($cannotDraw ? AcuityFinding::IncompleteRender : AcuityFinding::IncompleteLevel, $smallest);
    }

    /**
     * S-94, S-95: groups the near symbols by level, in the order the levels were shown, and
     * scores the first `symbolsPerLevel` of each. Correct means answered equals shown; a
     * symbol not seen (answered null) is wrong (S-47).
     *
     * @param  list<array{sequence: int, phase: string, level_index: int, shown: string, answered: string|null}>  $symbols
     * @return list<array{level_index: int, shown: int, correct: int, passed: bool}>
     */
    private function scoreLevels(array $symbols, AcuityRules $rules): array
    {
        $near = array_values(array_filter($symbols, fn (array $symbol): bool => $symbol['phase'] === 'near'));
        usort($near, fn (array $a, array $b): int => $a['sequence'] <=> $b['sequence']);

        $grouped = [];
        foreach ($near as $symbol) {
            $grouped[$symbol['level_index']][] = $symbol;
        }

        $levels = [];
        foreach ($grouped as $levelIndex => $levelSymbols) {
            // Extra symbols on a level are not scored: the protocol shows a fixed number.
            $scored = array_slice($levelSymbols, 0, $rules->symbolsPerLevel);
            $correct = count(array_filter($scored, fn (array $symbol): bool => $symbol['answered'] === $symbol['shown']));
            $levels[] = [
                'level_index' => $levelIndex,
                'shown' => count($scored),
                'correct' => $correct,
                'passed' => count($scored) === $rules->symbolsPerLevel && $correct >= $rules->passMark,
            ];
        }

        return $levels;
    }
}

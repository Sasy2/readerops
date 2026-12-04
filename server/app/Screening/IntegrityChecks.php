<?php

namespace App\Screening;

use App\Enums\QualityFlagType;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Was the screening done properly? Checks one screening's raw records for signs of misuse
 * (S-108 to S-116, A-43). The flags are for a person to review: they never change the
 * outcome or block a sale, because a system that silently refuses sales is worked around.
 */
class IntegrityChecks
{
    /**
     * @param  array<string, mixed>  $screening  the validated screening body
     * @param  ScreeningScore  $score  the server's outcome for it
     * @return list<array{type: QualityFlagType, detail: array<string, mixed>|null}>
     */
    public function check(array $screening, ScreeningScore $score, DateTimeInterface $dateOfBirth, IntegrityRules $rules): array
    {
        /** @var list<array<string, mixed>> $symbols */
        $symbols = $screening['symbols'];

        return array_values(array_filter([
            $this->tooFast($screening, $score, $rules),
            $this->trialTooFast($symbols, $rules),
            ...$this->calibration($screening, $rules),
            $this->lighting($screening, $rules),
            $this->noDistanceAid($screening, $symbols),
            $this->belowRenderFloor($symbols, $rules),
            $this->repeatedPattern($symbols, $rules),
            $this->powerMismatch($screening, $score, $dateOfBirth, $rules),
        ]));
    }

    /**
     * A-11: a screening that reached the near test faster than the protocol's minimum. One
     * that ended at a gate (e.g. under 18) is short for a good reason and is not flagged.
     *
     * @param  array<string, mixed>  $screening
     * @return array{type: QualityFlagType, detail: array<string, mixed>}|null
     */
    private function tooFast(array $screening, ScreeningScore $score, IntegrityRules $rules): ?array
    {
        if ($score->acuity === null || $screening['ended_at'] === null) {
            return null;
        }

        $durationMs = $this->milliseconds($screening['ended_at']) - $this->milliseconds($screening['started_at']);

        return $durationMs < $rules->minScreeningMs
            ? $this->flag(QualityFlagType::TooFast, ['duration_ms' => $durationMs, 'min_screening_ms' => $rules->minScreeningMs])
            : null;
    }

    /**
     * A-80: answers faster than a person can see the symbol and swipe.
     *
     * @param  list<array<string, mixed>>  $symbols
     * @return array{type: QualityFlagType, detail: array<string, mixed>}|null
     */
    private function trialTooFast(array $symbols, IntegrityRules $rules): ?array
    {
        $tooFast = array_filter($symbols, fn (array $symbol): bool => $symbol['answered'] !== null && $symbol['response_ms'] < $rules->minAnswerMs);

        return $tooFast === []
            ? null
            : $this->flag(QualityFlagType::TrialTooFast, ['count' => count($tooFast), 'min_answer_ms' => $rules->minAnswerMs]);
    }

    /**
     * S-04, A-82, A-43: no calibration, an implausible one, or an old one.
     *
     * @param  array<string, mixed>  $screening
     * @return list<array{type: QualityFlagType, detail: array<string, mixed>|null}>
     */
    private function calibration(array $screening, IntegrityRules $rules): array
    {
        $calibration = $screening['calibration'];
        if ($calibration === null) {
            return [$this->flag(QualityFlagType::Uncalibrated)];
        }

        $flags = [];
        $pxPerMm = (float) $calibration['px_per_mm'];
        if ($pxPerMm < $rules->pxPerMmMin || $pxPerMm > $rules->pxPerMmMax) {
            $flags[] = $this->flag(QualityFlagType::ImplausibleCalibration, ['px_per_mm' => $pxPerMm, 'min' => $rules->pxPerMmMin, 'max' => $rules->pxPerMmMax]);
        }

        $ageDays = (new DateTimeImmutable($calibration['calibrated_at']))->diff(new DateTimeImmutable($screening['started_at']))->days;
        if ($ageDays > $rules->calibrationMaxAgeDays) {
            $flags[] = $this->flag(QualityFlagType::OldCalibration, ['age_days' => $ageDays, 'max_age_days' => $rules->calibrationMaxAgeDays]);
        }

        return $flags;
    }

    /**
     * S-15: too dark or too bright to read small print. Phones without a light sensor send
     * no reading, which is not flagged.
     *
     * @param  array<string, mixed>  $screening
     * @return array{type: QualityFlagType, detail: array<string, mixed>}|null
     */
    private function lighting(array $screening, IntegrityRules $rules): ?array
    {
        $lux = $screening['ambient_lux'];
        if ($lux === null || ($lux >= $rules->luxMin && $lux <= $rules->luxMax)) {
            return null;
        }

        return $this->flag(QualityFlagType::LightingOutOfRange, ['lux' => $lux, 'min' => $rules->luxMin, 'max' => $rules->luxMax]);
    }

    /**
     * S-28: a check ran without its measuring string confirmed, so the distance is unknown.
     *
     * @param  array<string, mixed>  $screening
     * @param  list<array<string, mixed>>  $symbols
     * @return array{type: QualityFlagType, detail: array<string, mixed>}|null
     */
    private function noDistanceAid(array $screening, array $symbols): ?array
    {
        $phases = array_unique(array_column($symbols, 'phase'));
        $missing = [];
        if (in_array('distance', $phases, true) && ! $screening['distance_string_confirmed']) {
            $missing[] = 'distance';
        }
        if (in_array('near', $phases, true) && ! $screening['near_string_confirmed']) {
            $missing[] = 'near';
        }

        return $missing === [] ? null : $this->flag(QualityFlagType::NoDistanceAid, ['checks' => $missing]);
    }

    /**
     * A-75: a symbol drawn thinner than the screen can be trusted to draw sharply.
     *
     * @param  list<array<string, mixed>>  $symbols
     * @return array{type: QualityFlagType, detail: array<string, mixed>}|null
     */
    private function belowRenderFloor(array $symbols, IntegrityRules $rules): ?array
    {
        $thin = array_filter($symbols, fn (array $symbol): bool => (float) $symbol['stroke_device_px'] < $rules->minStrokePx);

        return $thin === []
            ? null
            : $this->flag(QualityFlagType::BelowRenderFloor, ['count' => count($thin), 'min_stroke_px' => $rules->minStrokePx]);
    }

    /**
     * Near answers that follow a fixed cycle of 1 to 4 directions, whatever was shown (S-62
     * shows them at random), e.g. someone swiping without looking.
     *
     * @param  list<array<string, mixed>>  $symbols
     * @return array{type: QualityFlagType, detail: array<string, mixed>}|null
     */
    private function repeatedPattern(array $symbols, IntegrityRules $rules): ?array
    {
        $near = array_values(array_filter($symbols, fn (array $symbol): bool => $symbol['phase'] === 'near' && $symbol['answered'] !== null));
        usort($near, fn (array $a, array $b): int => $a['sequence'] <=> $b['sequence']);
        $answers = array_column($near, 'answered');
        // Answers that all match what was shown are explained by the symbols, not a habit.
        if (count($answers) < $rules->repeatedPatternMinAnswers || $answers === array_column($near, 'shown')) {
            return null;
        }

        foreach ([1, 2, 3, 4] as $period) {
            $repeats = true;
            for ($i = $period; $i < count($answers); $i++) {
                if ($answers[$i] !== $answers[$i - $period]) {
                    $repeats = false;
                    break;
                }
            }
            if ($repeats) {
                return $this->flag(QualityFlagType::RepeatedPattern, ['pattern' => array_slice($answers, 0, $period), 'answers' => count($answers)]);
            }
        }

        return null;
    }

    /**
     * S-77: the phone's starting power must come from the age table, and the power chosen
     * for a BUY must be the one the fit confirmed.
     *
     * @param  array<string, mixed>  $screening
     * @return array{type: QualityFlagType, detail: array<string, mixed>}|null
     */
    private function powerMismatch(array $screening, ScreeningScore $score, DateTimeInterface $dateOfBirth, IntegrityRules $rules): ?array
    {
        $detail = [];

        $startingPower = $rules->scoring->startingPower(Scorer::ageOn($dateOfBirth, $screening['started_at']));
        $recommended = $screening['recommended_power'];
        if ($recommended !== null && $startingPower !== null && abs((float) $recommended - $startingPower) > 0.001) {
            $detail['recommended_power'] = (float) $recommended;
            $detail['age_table_power'] = $startingPower;
        }

        $chosen = $screening['chosen_power'];
        if ($score->fitPower !== null && $chosen !== null && abs((float) $chosen - $score->fitPower) > 0.001) {
            $detail['chosen_power'] = (float) $chosen;
            $detail['fit_power'] = $score->fitPower;
        }

        return $detail === [] ? null : $this->flag(QualityFlagType::PowerMismatch, $detail);
    }

    /**
     * @param  array<string, mixed>|null  $detail
     * @return array{type: QualityFlagType, detail: array<string, mixed>|null}
     */
    private function flag(QualityFlagType $type, ?array $detail = null): array
    {
        return ['type' => $type, 'detail' => $detail];
    }

    private function milliseconds(string $time): int
    {
        return (int) (new DateTimeImmutable($time))->format('Uv');
    }
}

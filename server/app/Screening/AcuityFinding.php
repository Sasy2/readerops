<?php

namespace App\Screening;

use App\Enums\ScreeningOutcome;

/**
 * What the near acuity ladder found (S-97 to S-100, S-96).
 */
enum AcuityFinding: string
{
    /** S-97: the smallest level passed is worse than the impairment line: go on to the fit check. */
    case Impaired = 'impaired';
    /** S-98: a level at or better than the impairment line was passed. */
    case NotImpaired = 'not_impaired';
    /** S-99: even the largest level was failed. */
    case NoLevelPassed = 'no_level_passed';
    /** S-96: the ladder stopped before it reached an answer. */
    case IncompleteLevel = 'incomplete_level';
    /** S-100: the next smaller level could not be drawn sharply on this screen. */
    case IncompleteRender = 'incomplete_render';

    /**
     * The outcome this finding settles on its own, with its reason, or null when the fit check
     * decides (Impaired, #34). The gates before the ladder still come first (S-101).
     *
     * @return array{outcome: ScreeningOutcome, reason: string}|null
     */
    public function outcome(): ?array
    {
        return match ($this) {
            self::Impaired => null,
            self::NotImpaired => ['outcome' => ScreeningOutcome::NoCorrectionNeeded, 'reason' => 'not_impaired'],
            self::NoLevelPassed => ['outcome' => ScreeningOutcome::Refer, 'reason' => 'no_level_passed'],
            self::IncompleteLevel, self::IncompleteRender => ['outcome' => ScreeningOutcome::Incomplete, 'reason' => $this->value],
        };
    }
}

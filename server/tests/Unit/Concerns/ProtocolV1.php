<?php

namespace Tests\Unit\Concerns;

use App\Screening\AcuityRules;
use App\Screening\IntegrityRules;
use App\Screening\ScoringRules;

/**
 * The v1.0.0 protocol numbers (database/seeders/ProtocolVersionSeeder.php, the same as
 * apps/distributor/src/screening/protocol.ts), for unit tests that run without a database.
 * tests/Feature/AcuityRulesTest.php checks they match the seeded version.
 */
trait ProtocolV1
{
    protected static function acuityRulesV1(): AcuityRules
    {
        return new AcuityRules(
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

    protected static function scoringRulesV1(): ScoringRules
    {
        return new ScoringRules(
            minAge: 35,
            ageToPower: [
                ['from' => 35, 'to' => 45, 'power' => 1.0],
                ['from' => 46, 'to' => 50, 'power' => 1.5],
                ['from' => 51, 'to' => 55, 'power' => 2.0],
                ['from' => 56, 'to' => 120, 'power' => 2.5],
            ],
            redFlagCount: 5,
            powerMin: 1.0,
            powerMax: 3.0,
            fitCheckLevelIndex: 8,
            acuity: self::acuityRulesV1(),
        );
    }

    /**
     * The v1.0.0 thresholds, with config/integrity.php's defaults for the rest.
     */
    protected static function integrityRulesV1(): IntegrityRules
    {
        return new IntegrityRules(
            minScreeningMs: 20000,
            minAnswerMs: 300,
            pxPerMmMin: 2.0,
            pxPerMmMax: 25.0,
            minStrokePx: 3.0,
            luxMin: 50,
            luxMax: 2000,
            calibrationMaxAgeDays: 30,
            repeatedPatternMinAnswers: 10,
            scoring: self::scoringRulesV1(),
        );
    }
}

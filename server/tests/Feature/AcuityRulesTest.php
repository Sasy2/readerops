<?php

namespace Tests\Feature;

use App\Models\ProtocolVersion;
use App\Screening\AcuityRules;
use Database\Seeders\ProtocolVersionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The ladder is scored with the numbers of the protocol version the phone ran (A-13).
 */
class AcuityRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_rules_come_from_the_protocol_version(): void
    {
        $this->seed(ProtocolVersionSeeder::class);

        $rules = AcuityRules::fromProtocol(ProtocolVersion::where('version', '1.0.0')->firstOrFail());

        // The same numbers tests/Unit/AcuityLadderTest.php scores with.
        $this->assertCount(12, $rules->ladder);
        $this->assertSame(['n' => 'N64', 'logmar' => 1.3], $rules->ladder[0]);
        $this->assertSame(['n' => 'N6', 'logmar' => 0.27], $rules->ladder[10]);
        $this->assertSame(5, $rules->symbolsPerLevel);
        $this->assertSame(3, $rules->passMark);
        $this->assertSame(0.27, $rules->impairmentLogmar);
        $this->assertSame(400, $rules->nearDistanceMm);
        $this->assertSame(3.0, $rules->minStrokePx);
    }
}

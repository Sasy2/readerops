<?php

namespace Tests\Feature;

use App\Models\ProtocolVersion;
use App\Screening\IntegrityRules;
use App\Screening\ScoringRules;
use Database\Seeders\ProtocolVersionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Unit\Concerns\ProtocolV1;

/**
 * A screening is scored with the numbers of the protocol version the phone ran (A-13), and
 * the unit tests' v1.0.0 fixture is exactly the seeded v1.0.0.
 */
class ScoringRulesTest extends TestCase
{
    use ProtocolV1;
    use RefreshDatabase;

    public function test_the_rules_come_from_the_protocol_version(): void
    {
        $this->seed(ProtocolVersionSeeder::class);

        $rules = ScoringRules::fromProtocol(ProtocolVersion::where('version', '1.0.0')->firstOrFail());

        $this->assertEquals(self::scoringRulesV1(), $rules);
    }

    public function test_the_integrity_rules_come_from_the_protocol_and_config(): void
    {
        $this->seed(ProtocolVersionSeeder::class);

        $rules = IntegrityRules::fromProtocol(ProtocolVersion::where('version', '1.0.0')->firstOrFail());

        $this->assertEquals(self::integrityRulesV1(), $rules);
    }

    public function test_the_starting_power_comes_from_the_age_table(): void
    {
        $rules = self::scoringRulesV1();

        $this->assertSame(1.0, $rules->startingPower(35));
        $this->assertSame(1.5, $rules->startingPower(50));
        $this->assertSame(2.5, $rules->startingPower(120));
        $this->assertNull($rules->startingPower(121));
    }
}

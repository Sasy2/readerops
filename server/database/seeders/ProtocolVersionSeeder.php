<?php

namespace Database\Seeders;

use App\Models\ProtocolVersion;
use Illuminate\Database\Seeder;

/**
 * Seeds protocol v1.0.0 with the defaults from the requirements, as a draft. It is not
 * published here: publishing needs the name of the person who reviewed it (A-68), and a
 * seeder must not invent one. An admin publishes it with the reviewer's name, and from then
 * on it is the active version.
 */
class ProtocolVersionSeeder extends Seeder
{
    /**
     * The v1.0.0 defaults, the same values as apps/distributor/src/screening/protocol.ts.
     *
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'version' => '1.0.0',
        // Q-02 is open (35 or 40). 35 is the default the ticket asks for; change it in a
        // new draft when Q-02 is decided, never in code.
        'min_age' => 35,
        'age_to_power' => [
            ['from' => 35, 'to' => 45, 'power' => 1.0],
            ['from' => 46, 'to' => 50, 'power' => 1.5],
            ['from' => 51, 'to' => 55, 'power' => 2.0],
            ['from' => 56, 'to' => 120, 'power' => 2.5],
        ],
        'red_flags' => [
            'Do you have diabetes?',
            'Do you have high blood pressure?',
            'Do you have a thyroid problem?',
            'Do you have rheumatoid arthritis?',
            'Do you have any eye disease you know of?',
        ],
        'min_screening_ms' => 20000,
        'ladder' => [
            ['n' => 'N64', 'logmar' => 1.3],
            ['n' => 'N50.4', 'logmar' => 1.19],
            ['n' => 'N40', 'logmar' => 1.09],
            ['n' => 'N32', 'logmar' => 1.0],
            ['n' => 'N25.6', 'logmar' => 0.9],
            ['n' => 'N20', 'logmar' => 0.79],
            ['n' => 'N16', 'logmar' => 0.7],
            ['n' => 'N12.8', 'logmar' => 0.6],
            ['n' => 'N10', 'logmar' => 0.49],
            ['n' => 'N8', 'logmar' => 0.4],
            ['n' => 'N6', 'logmar' => 0.27],
            ['n' => 'N3.2', 'logmar' => 0.0],
        ],
        'symbols_per_level' => 5,
        'pass_mark' => 3,
        'impairment_logmar' => 0.27,
        'near_distance_mm' => 400,
        'test_field_margin_deg' => 0.5,
        'start_level_index' => 4,
        // Q-41 is open: the spec says 6 px, but no current phone draws N6 that thick.
        'min_stroke_px' => 3,
        'distance_check_mm' => 3000,
        'distance_check_logmar' => 0.18,
        'power_min' => 1.0,
        'power_max' => 3.0,
        'fit_check_level_index' => 8,
        'min_answer_ms' => 300,
        'plausible_px_per_mm_min' => 2,
        'plausible_px_per_mm_max' => 25,
        'practice_level_index' => 0,
        'practice_symbols' => 3,
        'practice_pass_mark' => 2,
    ];

    public function run(): void
    {
        ProtocolVersion::firstOrCreate(['version' => self::DEFAULTS['version']], self::DEFAULTS);
    }
}

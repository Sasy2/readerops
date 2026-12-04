<?php

namespace Tests\Feature\Concerns;

use App\Models\Customer;
use App\Models\ProtocolVersion;
use Illuminate\Support\Str;

/**
 * Valid POST /api/distributor/screenings bodies, for $this->customer screened with
 * $this->protocol, which the test sets up.
 *
 * @property Customer $customer
 * @property ProtocolVersion $protocol
 */
trait ScreeningPayloads
{
    /**
     * A valid body as the phone sends it: one near symbol answered, one not seen.
     *
     * @return array<string, mixed>
     */
    protected function screening(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'protocol_version' => $this->protocol->version,
            'calibration' => [
                'px_per_mm' => 11.4, 'dpr' => 3, 'screen_width' => 412, 'screen_height' => 915,
                'user_agent' => 'Chrome/120', 'calibrated_at' => '2026-12-06T09:00:00Z', 'smallest_drawable_index' => 13,
            ],
            'started_at' => '2026-12-06T10:00:00Z',
            'ended_at' => '2026-12-06T10:03:00Z',
            'step_times' => ['consent' => '2026-12-06T10:00:00Z', 'near' => '2026-12-06T10:01:30Z'],
            'brightness_confirmed' => true,
            'ambient_lux' => 319.6,
            'distance_string_confirmed' => true,
            'near_string_confirmed' => true,
            'red_flag_answers' => [['question' => 'sudden_vision_loss', 'answer' => false]],
            'symbols' => [
                $this->symbol(1, 'up'),
                $this->symbol(2, null),
            ],
            'fit_attempts' => [['power' => 2.0, 'clarity' => 'at']],
            'recommended_power' => 2.0,
            'chosen_power' => 2.0,
            'ladder' => ['smallest_passed_index' => 9, 'stop_reason' => 'failed_level'],
            'provisional' => ['outcome' => 'BUY', 'reason' => 'fit_confirmed'],
        ];
    }

    /**
     * A body the server scores BUY: all 5 red flags answered no, distance passed, near
     * passed down to N8 and failed at N6, and +1.50 read 5 of 5, clear at the string.
     *
     * @return array<string, mixed>
     */
    protected function scorableScreening(): array
    {
        $sequence = 0;
        $run = function (string $phase, ?int $levelIndex, int $correct, ?float $power = null) use (&$sequence): array {
            $symbols = [];
            for ($i = 0; $i < 5; $i++) {
                $symbols[] = [...$this->symbol(++$sequence, $i < $correct ? 'up' : null), 'phase' => $phase, 'level_index' => $levelIndex, 'lens_power' => $power];
            }

            return $symbols;
        };

        // S-36, #210: the phone sends a distance symbol with no ladder level.
        $symbols = $run('distance', null, 5);
        foreach ([4, 5, 6, 7, 8, 9] as $level) {
            $symbols = [...$symbols, ...$run('near', $level, 5)];
        }

        return [
            ...$this->screening(),
            'red_flag_answers' => array_map(fn (int $i): array => ['question' => "Question $i", 'answer' => false], range(1, 5)),
            'symbols' => [...$symbols, ...$run('near', 10, 1), ...$run('fit', 8, 5, 1.5)],
            'fit_attempts' => [['power' => 1.5, 'clarity' => 'at']],
            'recommended_power' => 1.5,
            'chosen_power' => 1.5,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function symbol(int $sequence, ?string $answered): array
    {
        return [
            'sequence' => $sequence, 'phase' => 'near', 'level_index' => 10, 'n' => 'N8', 'logmar' => 0.4,
            'eye' => 'both', 'pinhole' => false, 'lens_power' => null, 'shown' => 'up', 'answered' => $answered,
            'response_ms' => 1840, 'stroke_device_px' => 9.2, 'shown_at' => '2026-12-06T10:01:40Z',
        ];
    }
}

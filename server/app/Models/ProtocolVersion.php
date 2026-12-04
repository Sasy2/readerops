<?php

namespace App\Models;

use App\Enums\ProtocolStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\ProtocolVersionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One version of the near vision screening protocol: every number the screening uses
 * (A-08 to A-11, A-69 to A-82). A draft can be edited; once published with a reviewer it
 * never changes, and the database enforces that (A-68). The version published last is the
 * active one (A-13). Auditable, so every create, edit and publish is in the audit log.
 *
 * @property int $id
 * @property string $version
 * @property ProtocolStatus $status
 * @property int $min_age
 * @property list<array{from: int, to: int, power: float}> $age_to_power
 * @property list<string> $red_flags
 * @property int $min_screening_ms
 * @property list<array{n: string, logmar: float}> $ladder
 * @property int $symbols_per_level
 * @property int $pass_mark
 * @property float $impairment_logmar
 * @property int $near_distance_mm
 * @property float $test_field_margin_deg
 * @property int $start_level_index
 * @property float $min_stroke_px
 * @property int $distance_check_mm
 * @property float $distance_check_logmar
 * @property float $power_min
 * @property float $power_max
 * @property int $fit_check_level_index
 * @property int $min_answer_ms
 * @property float $plausible_px_per_mm_min
 * @property float $plausible_px_per_mm_max
 * @property int $practice_level_index
 * @property int $practice_symbols
 * @property int $practice_pass_mark
 * @property string|null $reviewer_name
 * @property Carbon|null $reviewed_on
 * @property Carbon|null $published_at
 * @property string|null $created_by
 * @property string|null $published_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class ProtocolVersion extends Model
{
    use Auditable;

    /** @use HasFactory<ProtocolVersionFactory> */
    use HasFactory;

    /**
     * The protocol values an admin sets on a draft. Status, review and publishing fields are
     * only ever set by publish().
     *
     * @var list<string>
     */
    protected $fillable = [
        'version',
        'min_age',
        'age_to_power',
        'red_flags',
        'min_screening_ms',
        'ladder',
        'symbols_per_level',
        'pass_mark',
        'impairment_logmar',
        'near_distance_mm',
        'test_field_margin_deg',
        'start_level_index',
        'min_stroke_px',
        'distance_check_mm',
        'distance_check_logmar',
        'power_min',
        'power_max',
        'fit_check_level_index',
        'min_answer_ms',
        'plausible_px_per_mm_min',
        'plausible_px_per_mm_max',
        'practice_level_index',
        'practice_symbols',
        'practice_pass_mark',
    ];

    /**
     * Unset status means draft, matching the column default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProtocolStatus::Draft->value,
    ];

    /**
     * A-13: the version screenings run under now, the one published last; null until any
     * version is published. Derived rather than stored, so there is never more than one and
     * publishing never has to touch an older, frozen version.
     */
    public static function active(): ?self
    {
        return self::query()->published()->latest('published_at')->orderByDesc('id')->first();
    }

    /**
     * @param  Builder<ProtocolVersion>  $query
     * @return Builder<ProtocolVersion>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProtocolStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status === ProtocolStatus::Published;
    }

    /**
     * A-68: publish this draft, which makes it the active version. After this the row is
     * frozen. The caller checks it is still a draft.
     *
     * @param  string|null  $publishedBy  the admin's Supabase user id
     */
    public function publish(string $reviewerName, string $reviewedOn, ?string $publishedBy): void
    {
        $this->forceFill([
            'status' => ProtocolStatus::Published,
            'reviewer_name' => $reviewerName,
            'reviewed_on' => $reviewedOn,
            'published_at' => now(),
            'published_by' => $publishedBy,
        ])->save();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        // Decimal columns are read as floats, so the API returns numbers, not strings.
        return [
            'status' => ProtocolStatus::class,
            'age_to_power' => 'array',
            'red_flags' => 'array',
            'ladder' => 'array',
            'impairment_logmar' => 'float',
            'test_field_margin_deg' => 'float',
            'min_stroke_px' => 'float',
            'distance_check_logmar' => 'float',
            'power_min' => 'float',
            'power_max' => 'float',
            'plausible_px_per_mm_min' => 'float',
            'plausible_px_per_mm_max' => 'float',
            'reviewed_on' => 'date',
            'published_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Query of GET /api/admin/metrics/usage and /api/admin/metrics/dprize: the period, and
 * optionally one region.
 */
class UsageMetricsRequest extends FormRequest
{
    /** The longest period one request covers, so the day-by-day series stays small. */
    private const MAX_DAYS = 366;

    /** The default period: the last 30 days, today included. */
    private const DEFAULT_DAYS = 30;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** First day, `YYYY-MM-DD`. Default: 29 days before `to`. */
            'from' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:today'],
            /** Last day, `YYYY-MM-DD`, not after today. Default: today. The 7- and 30-day activity counts end on this day. */
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today'],
            /** Only distributors in this region, and their screenings, customers and sales. */
            'region_id' => ['sometimes', 'integer', Rule::exists('regions', 'id')],
            /** A-35: `json` (the default) or `csv`, a `metric,value` download of the same numbers. */
            'format' => ['sometimes', 'string', Rule::in(['json', 'csv'])],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->from()->diffInDays($this->to()) + 1 > self::MAX_DAYS) {
                    $validator->errors()->add('from', 'Choose a period of at most '.self::MAX_DAYS.' days.');
                }
            },
        ];
    }

    public function from(): CarbonImmutable
    {
        return $this->has('from')
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->string('from')->toString())->startOfDay()
            : $this->to()->subDays(self::DEFAULT_DAYS - 1);
    }

    public function to(): CarbonImmutable
    {
        return $this->has('to')
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->string('to')->toString())->startOfDay()
            : CarbonImmutable::today();
    }

    /**
     * A-35: whether the admin asked for a CSV download.
     */
    public function wantsCsv(): bool
    {
        return $this->query('format') === 'csv';
    }

    public function regionId(): ?int
    {
        return $this->has('region_id') ? $this->integer('region_id') : null;
    }
}

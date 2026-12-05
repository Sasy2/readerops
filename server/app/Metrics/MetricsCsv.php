<?php

namespace App\Metrics;

use BackedEnum;
use Illuminate\Http\Response;

/**
 * A-35: any metric view as a CSV download. The view's JSON is flattened into two columns,
 * `metric` and `value`, one row per number, so every view exports the same way and opens in
 * a spreadsheet without set-up.
 */
class MetricsCsv
{
    /**
     * @param  array<string, mixed>  $metrics  the view's `data`, as its JSON response has it
     * @param  string  $filename  e.g. `usage-metrics-2026-11-07-to-2026-12-06.csv`
     */
    public function download(array $metrics, string $filename): Response
    {
        $file = fopen('php://temp', 'r+');
        fputcsv($file, ['metric', 'value'], escape: '');
        foreach ($this->rows($metrics) as $name => $value) {
            fputcsv($file, [$name, $value], escape: '');
        }
        rewind($file);
        $csv = stream_get_contents($file);
        fclose($file);

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Dotted names for every value, e.g. `active_distributors.last_7_days`. Null is an empty
     * cell and a boolean 1 or 0.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, string|int|float>
     */
    private function rows(array $values, string $prefix = ''): array
    {
        $rows = [];
        foreach ($values as $key => $value) {
            $name = $prefix.$key;
            if (! is_array($value)) {
                $rows[$name] = $this->cell($value);

                continue;
            }
            $rows += $this->rows(array_is_list($value) ? $this->byDate($value) : $value, $name.'.');
        }

        return $rows;
    }

    /**
     * A daily series is named by its dates (`screenings.by_day.2026-11-07.screenings`), so it
     * reads by day; any other list by position.
     *
     * @param  list<mixed>  $items
     * @return array<array-key, mixed>
     */
    private function byDate(array $items): array
    {
        $dated = array_filter($items, fn (mixed $item): bool => is_array($item) && isset($item['date']));
        if ($items === [] || count($dated) !== count($items)) {
            return $items;
        }

        return array_combine(
            array_column($items, 'date'),
            array_map(fn (array $item): array => array_diff_key($item, ['date' => true]), $items),
        );
    }

    private function cell(mixed $value): string|int|float
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 1 : 0,
            $value instanceof BackedEnum => $value->value,
            is_int($value), is_float($value) => $value,
            default => (string) $value,
        };
    }
}

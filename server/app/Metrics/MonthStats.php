<?php

namespace App\Metrics;

/**
 * One distributor's work in one calendar month (D-32). Commission is in whole pesewas.
 */
final readonly class MonthStats
{
    public function __construct(
        public string $from,
        public string $to,
        public int $screenings,
        public int $sales,
        public int $walkAways,
        public int $verifiedPesewas,
        public int $pendingPesewas,
    ) {}
}

<?php

namespace App\Screening;

/**
 * The near acuity ladder's result, recomputed from the raw symbols (S-94 to S-100).
 */
final readonly class AcuityResult
{
    /**
     * @param  int|null  $smallestPassedIndex  ladder index of the smallest level passed
     * @param  list<array{level_index: int, shown: int, correct: int, passed: bool}>  $levels  each near level scored, in the order shown
     */
    public function __construct(
        public AcuityFinding $finding,
        public ?int $smallestPassedIndex,
        public array $levels,
    ) {}
}

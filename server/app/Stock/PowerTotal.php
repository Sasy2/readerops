<?php

namespace App\Stock;

/**
 * A-23: how many pairs of one lens power exist, in the store and with all distributors.
 */
final readonly class PowerTotal
{
    /**
     * @param  string  $lensPower  dioptres, two decimals, e.g. "2.25"
     * @param  int  $store  pairs in Eyecon's store
     * @param  int  $distributors  pairs held by all distributors together
     * @param  int|null  $lowStockThreshold  A-24; null when none is set
     */
    public function __construct(
        public string $lensPower,
        public int $store,
        public int $distributors,
        public ?int $lowStockThreshold,
    ) {}

    public function total(): int
    {
        return $this->store + $this->distributors;
    }
}

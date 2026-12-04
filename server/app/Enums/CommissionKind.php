<?php

namespace App\Enums;

/**
 * Which rate a commission line was paid at (A-16, A-17).
 */
enum CommissionKind: string
{
    /** A-16: a customer's first pair. */
    case Sale = 'sale';

    /** A-17, D-29: a customer who had already bought a pair. */
    case SecondPair = 'second_pair';
}

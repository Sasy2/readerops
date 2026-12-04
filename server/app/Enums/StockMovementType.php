<?php

namespace App\Enums;

/**
 * Why a stock quantity changed (stock_movements.type). Allocation (#25), returns and
 * write-offs (#26) add their own cases.
 */
enum StockMovementType: string
{
    /** A-18: new stock arrived at Eyecon's store. */
    case Received = 'received';
}

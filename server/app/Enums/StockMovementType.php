<?php

namespace App\Enums;

/**
 * Why a stock quantity changed (stock_movements.type). Confirming an allocation (#39),
 * returns and write-offs (#26) add their own cases. Allocating alone moves nothing (A-21).
 */
enum StockMovementType: string
{
    /** A-18: new stock arrived at Eyecon's store. */
    case Received = 'received';
}

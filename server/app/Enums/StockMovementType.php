<?php

namespace App\Enums;

/**
 * Why a stock quantity changed (stock_movements.type). Confirming an allocation (#39) adds
 * its own case. Allocating alone moves nothing (A-21).
 */
enum StockMovementType: string
{
    /** A-18: new stock arrived at Eyecon's store. */
    case Received = 'received';

    /**
     * A-26: a distributor brought pairs back to the store. Written twice: negative on the
     * distributor, positive on the store. Lowers what the distributor owes (A-66, #27).
     */
    case Returned = 'returned';

    /** A-27: pairs lost, broken or stolen; the reason is in the movement's note. */
    case WrittenOff = 'written_off';
}

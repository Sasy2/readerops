<?php

namespace App\Enums;

/**
 * Why a stock quantity changed (stock_movements.type). Allocating alone moves nothing (A-21):
 * stock moves when the distributor confirms the allocation.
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

    /**
     * A-21, D-23: a distributor confirmed an allocation. Written twice per lens power: negative
     * on the store, positive on the distributor, for the pairs that arrived.
     */
    case Allocated = 'allocated';

    /** A-27: pairs lost, broken or stolen; the reason is in the movement's note. */
    case WrittenOff = 'written_off';

    /** D-28: one pair left a distributor's stock in a sale; the note holds the sale's id. */
    case Sold = 'sold';
}

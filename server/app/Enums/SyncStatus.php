<?php

namespace App\Enums;

/**
 * D-39: what happened to one record of a sync.
 */
enum SyncStatus: string
{
    /** Stored now. */
    case Accepted = 'accepted';

    /**
     * Already stored, by an earlier sync of the same record (X-06), or a customer whose phone
     * was already registered. Nothing new was stored; the stored record is returned.
     */
    case Duplicate = 'duplicate';

    /** Not stored, with the reason. */
    case Rejected = 'rejected';
}

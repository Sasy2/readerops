<?php

namespace App\Enums;

/**
 * A-49, X-05: whether a commission line counts toward the distributor's earnings yet.
 */
enum CommissionStatus: string
{
    /** The sale or its screening raised a quality flag, so a person reviews it first. */
    case Pending = 'pending';

    /** The server accepted the sale with nothing to review: the commission is earned. */
    case Verified = 'verified';
}

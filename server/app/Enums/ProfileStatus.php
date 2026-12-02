<?php

namespace App\Enums;

/**
 * A-05: a deactivated profile is refused on every request, even with a valid token.
 */
enum ProfileStatus: string
{
    case Active = 'active';
    case Deactivated = 'deactivated';
}

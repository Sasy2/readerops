<?php

namespace App\Enums;

/**
 * What a screening concluded (S-69). The server decides the final one; the phone's
 * provisional one is kept only to compare (S-73).
 */
enum ScreeningOutcome: string
{
    case Buy = 'BUY';
    case Refer = 'REFER';
    case Blocked = 'BLOCKED';
    case NoCorrectionNeeded = 'NO_CORRECTION_NEEDED';
    case Incomplete = 'INCOMPLETE';
}

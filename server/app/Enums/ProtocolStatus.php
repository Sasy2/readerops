<?php

namespace App\Enums;

/**
 * A-12, A-13: a draft can be edited; a published version never changes again (A-68).
 */
enum ProtocolStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

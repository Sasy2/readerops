<?php

namespace App\Enums;

/**
 * X-02: what a signed-in user may do. Stored in profiles.role (docs/auth.md > Roles).
 */
enum ProfileRole: string
{
    case Admin = 'admin';
    case Distributor = 'distributor';
    case Reviewer = 'reviewer';
}

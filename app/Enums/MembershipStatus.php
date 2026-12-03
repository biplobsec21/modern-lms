<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A suspended membership grants nothing (business rule 2); it is kept so the
 * person's history in the organization stays intact.
 */
enum MembershipStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}

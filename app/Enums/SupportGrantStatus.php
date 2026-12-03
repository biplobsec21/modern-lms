<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The stored status of a support grant (PRV-16). What people see is
 * SupportGrantState, which also depends on the clock.
 */
enum SupportGrantStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Denied = 'denied';
    case Cancelled = 'cancelled';
    case Ended = 'ended';
}

<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why an approved grant ended before its end time.
 */
enum SupportGrantEndReason: string
{
    /** An owner of the organization ended it. */
    case Owner = 'owner';

    /** The person who requested it gave it up. */
    case Requester = 'requester';

    /** The organization was suspended or archived. */
    case OrganizationStatus = 'organization_status';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Ended by an owner',
            self::Requester => 'Given up by the requester',
            self::OrganizationStatus => 'Ended when the organization was suspended or archived',
        };
    }
}

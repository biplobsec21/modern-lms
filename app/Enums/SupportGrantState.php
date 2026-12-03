<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A support grant as people see it at a given moment (PRV-16): the stored
 * status read against the clock. A pending request lapses after 24 hours, an
 * approved grant is active until its end time and expired after it.
 */
enum SupportGrantState: string
{
    case Pending = 'pending';
    case Lapsed = 'lapsed';
    case Active = 'active';
    case Expired = 'expired';
    case Denied = 'denied';
    case Cancelled = 'cancelled';
    case Ended = 'ended';

    /**
     * Pending or active: the requester cannot open a second one.
     */
    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Active;
    }

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for approval',
            self::Lapsed => 'Lapsed',
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Denied => 'Denied',
            self::Cancelled => 'Cancelled',
            self::Ended => 'Ended',
        };
    }
}

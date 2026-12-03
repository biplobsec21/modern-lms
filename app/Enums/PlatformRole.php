<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Platform authority (ROL-12), held on the user and separate from every
 * organization role: it gives no membership and no organization permission.
 * Platform staff reach organization data only through a support grant
 * (PRV-16).
 */
enum PlatformRole: string
{
    /** Runs the console: creates organizations and changes their status. */
    case Administrator = 'administrator';

    /** Sees the organization list and requests support grants. */
    case Support = 'support';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Platform administrator',
            self::Support => 'Platform support',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Organizations;

use App\Domain\DomainException;
use App\Enums\OrganizationStatus;

/**
 * An organization status change that is not allowed (ORG-01).
 */
class StatusChangeRefused extends DomainException
{
    public static function notAllowed(OrganizationStatus $from, OrganizationStatus $to): self
    {
        return new self('An organization that is :from cannot be made :to.', [
            'from' => mb_strtolower(__($from->label())),
            'to' => mb_strtolower(__($to->label())),
        ]);
    }

    public static function reasonRequired(): self
    {
        return new self('Give a reason for suspending or archiving the organization.');
    }
}

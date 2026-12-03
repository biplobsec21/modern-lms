<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use LogicException;

/**
 * A row of one organization was about to be written while another
 * organization is selected (business rule 1).
 */
final class OrganizationMismatch extends LogicException
{
    public static function onWrite(): self
    {
        return new self('This record belongs to another organization and cannot be written here.');
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Domain\DomainException;

/**
 * A role change that the access rules refuse (ROL-03, ROL-06, ROL-13).
 */
class AccessDenied extends DomainException
{
    public static function permissionNotHeld(string $permission): self
    {
        return new self('You cannot grant the permission ":permission", because you do not hold it.', ['permission' => $permission]);
    }

    public static function ownerRoleRestricted(): self
    {
        return new self('Only an owner can grant or revoke the owner role.');
    }

    public static function systemRoleReadOnly(): self
    {
        return new self('System roles cannot be changed or deleted. Create a custom role from it instead.');
    }

    public static function actOnSelf(): self
    {
        return new self('You cannot do this to your own account.');
    }

    public static function roleStillHeld(int $holders): self
    {
        return new self('This role cannot be deleted while :count people hold it.', ['count' => $holders]);
    }

    public static function roleInvited(int $invitations): self
    {
        return new self('This role cannot be deleted while :count pending invitations offer it.', ['count' => $invitations]);
    }

    public static function ownerRequired(): self
    {
        return new self('The organization needs an owner. Make someone else an owner first.');
    }

    public static function targetHoldsMore(): self
    {
        return new self('You cannot manage someone who holds permissions you do not have.');
    }

    public static function accountNotSolelyOfOrganization(): self
    {
        return new self('Your organization cannot change how this account signs in. The person can use "Forgot password", or contact platform support.');
    }

    public static function roleNotAvailable(): self
    {
        return new self('That role does not exist in this organization.');
    }

    public static function alreadyHeld(): self
    {
        return new self('This person already holds that role.');
    }

    public static function notHeld(): self
    {
        return new self('This person does not hold that role.');
    }
}

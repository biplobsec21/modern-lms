<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Groups of audited actions, used to filter the audit history (AUD-04).
 */
enum AuditActionGroup: string
{
    case Organization = 'organization';
    case Periods = 'periods';
    case Features = 'features';
    case Curriculum = 'curriculum';
    case Files = 'files';
    case Membership = 'membership';
    case Invitation = 'invitation';
    case UserAdministration = 'user_administration';
    case Access = 'access';
    case Authentication = 'authentication';
    case Account = 'account';
    case Security = 'security';
    case Audit = 'audit';
    case Support = 'support';
    case Platform = 'platform';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Organization => 'Organization',
            self::Periods => 'Academic periods',
            self::Features => 'Features',
            self::Curriculum => 'Curriculum',
            self::Files => 'Files',
            self::Membership => 'Membership',
            self::Invitation => 'Invitations',
            self::UserAdministration => 'User administration',
            self::Access => 'Roles and access',
            self::Authentication => 'Sign-in',
            self::Account => 'Account',
            self::Security => 'Security',
            self::Audit => 'Audit log',
            self::Support => 'Support access',
            self::Platform => 'Platform staff',
        };
    }

    /**
     * @return list<AuditAction>
     */
    public function actions(): array
    {
        return array_values(array_filter(AuditAction::cases(), fn (AuditAction $action) => $action->group() === $this));
    }

    /**
     * Groups that appear in an organization's history.
     *
     * @return list<self>
     */
    public static function forOrganizations(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $group) => array_filter($group->actions(), fn (AuditAction $action) => ! $action->isPlatform() && ! $action->isRetired()) !== [],
        ));
    }
}

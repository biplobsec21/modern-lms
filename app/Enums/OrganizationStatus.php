<?php

declare(strict_types=1);

namespace App\Enums;

enum OrganizationStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    /**
     * Status changes a platform administrator may make (ORG-01). An archived
     * organization can be reactivated; records are kept either way (ORG-08).
     */
    public function canMoveTo(self $target): bool
    {
        return match ($this) {
            self::Active => $target === self::Suspended || $target === self::Archived,
            self::Suspended => $target === self::Active || $target === self::Archived,
            self::Archived => $target === self::Active,
        };
    }

    /**
     * Suspending and archiving must say why.
     */
    public function needsReason(): bool
    {
        return $this !== self::Active;
    }

    /**
     * The audit action recorded when an organization moves to this status.
     */
    public function auditAction(): AuditAction
    {
        return match ($this) {
            self::Active => AuditAction::OrganizationReactivated,
            self::Suspended => AuditAction::OrganizationSuspended,
            self::Archived => AuditAction::OrganizationArchived,
        };
    }

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::Archived => 'Archived',
        };
    }
}

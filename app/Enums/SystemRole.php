<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The system role templates (ROL-02): the roles of specification sections
 * 4.1 and 4.3 that sign in to an organization.
 *
 * Each is a global role (no organization) shared by every organization; its
 * permissions come from Permission::heldBy() and are written to the database
 * by SyncPermissions, so organizations cannot edit them and a release that
 * changes a template changes it everywhere. Most hold few permissions until
 * their features exist.
 *
 * The value is the role's name in the roles table.
 */
enum SystemRole: string
{
    case Owner = 'owner';
    case Administrator = 'administrator';
    case TrainingManager = 'training_manager';
    case Teacher = 'teacher';
    case Assessor = 'assessor';
    case Learner = 'learner';
    case Guardian = 'guardian';
    case InternalVerifier = 'internal_verifier';
    case ExternalVerifier = 'external_verifier';
    case WorkplaceSupervisor = 'workplace_supervisor';
    case EmployerContact = 'employer_contact';
    case Observer = 'observer';
    case Applicant = 'applicant';
    case Invigilator = 'invigilator';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Administrator => 'Administrator',
            self::TrainingManager => 'Training manager',
            self::Teacher => 'Teacher',
            self::Assessor => 'Assistant / assessor',
            self::Learner => 'Learner',
            self::Guardian => 'Guardian',
            self::InternalVerifier => 'Internal verifier',
            self::ExternalVerifier => 'External verifier',
            self::WorkplaceSupervisor => 'Workplace supervisor',
            self::EmployerContact => 'Employer contact',
            self::Observer => 'Observer',
            self::Applicant => 'Applicant',
            self::Invigilator => 'Invigilator',
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return array_values(array_filter(
            Permission::cases(),
            fn (Permission $permission) => in_array($this, $permission->heldBy(), true),
        ));
    }

    public static function isSystemName(string $name): bool
    {
        return self::tryFrom($name) !== null
            || in_array(mb_strtolower(trim($name)), array_map(fn (self $role) => mb_strtolower($role->label()), self::cases()), true);
    }
}

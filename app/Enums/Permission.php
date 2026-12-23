<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The organization permission catalogue (ROL-01, ROL-06, ROL-07).
 *
 * Fixed and code-defined: organizations bundle these into roles but cannot
 * add to them. There is no wildcard and no platform permission here.
 *
 * Every method is a match without a default arm, so a new case cannot be
 * added without deciding its group, label and which system templates
 * hold it; the generated permission matrix test fails on a missing decision.
 */
enum Permission: string
{
    case UpdateOrganization = 'organization:update';
    case ManageAcademicPeriods = 'period:manage';
    case ManageFeatures = 'feature:manage';

    case ManageMembers = 'member:manage';
    case CreateInvitation = 'invitation:create';
    case CancelInvitation = 'invitation:cancel';

    case ViewUsers = 'user:view';
    case CreateUser = 'user:create';
    case ResetUserPassword = 'user:reset-password';
    case UpdateUserMobile = 'user:update-mobile';

    case ManageRoleAssignments = 'role-assignment:manage';
    case ManageRoles = 'role:manage';
    case ViewPermissionMatrix = 'access:view-matrix';

    case ViewCourses = 'course:view';
    case AuthorCourses = 'course:author';
    case ManageCourses = 'course:manage';
    case PublishCourses = 'course:publish';
    case ManagePrograms = 'program:manage';

    case ViewResources = 'resource:view';
    case AuthorResources = 'resource:author';
    case ManageResources = 'resource:manage';

    case ViewAudit = 'audit:view';
    case ExportAudit = 'audit:export';

    public function group(): PermissionGroup
    {
        return match ($this) {
            self::UpdateOrganization, self::ManageAcademicPeriods, self::ManageFeatures => PermissionGroup::Organization,
            self::ManageMembers, self::CreateInvitation, self::CancelInvitation => PermissionGroup::Membership,
            self::ViewUsers, self::CreateUser, self::ResetUserPassword, self::UpdateUserMobile => PermissionGroup::UserAdministration,
            self::ManageRoleAssignments, self::ManageRoles, self::ViewPermissionMatrix => PermissionGroup::Access,
            self::ViewCourses, self::AuthorCourses, self::ManageCourses, self::PublishCourses, self::ManagePrograms,
            self::ViewResources, self::AuthorResources, self::ManageResources => PermissionGroup::Curriculum,
            self::ViewAudit, self::ExportAudit => PermissionGroup::Audit,
        };
    }

    /**
     * Separate permissions are never bundled into a broader one (ROL-07):
     * they must be chosen on their own and are marked in role editors.
     */
    public function isSeparate(): bool
    {
        return match ($this) {
            self::ManageRoles => true,
            self::UpdateOrganization,
            self::ManageAcademicPeriods,
            self::ManageFeatures,
            self::ManageMembers,
            self::CreateInvitation,
            self::CancelInvitation,
            self::ViewUsers,
            self::CreateUser,
            self::ResetUserPassword,
            self::UpdateUserMobile,
            self::ManageRoleAssignments,
            self::ViewPermissionMatrix,
            self::ViewAudit,
            self::ViewCourses,
            self::AuthorCourses,
            self::ManageCourses,
            self::PublishCourses,
            self::ManagePrograms,
            self::ViewResources,
            self::AuthorResources,
            self::ManageResources,
            self::ExportAudit => false,
        };
    }

    /**
     * The system role templates that hold this permission.
     *
     * @return list<SystemRole>
     */
    public function heldBy(): array
    {
        return match ($this) {
            self::ManageRoles => [SystemRole::Owner],
            self::ViewCourses,
            self::ViewResources => [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager, SystemRole::Teacher, SystemRole::Assessor],
            self::AuthorCourses,
            self::AuthorResources => [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager, SystemRole::Teacher],
            self::ManageCourses,
            self::PublishCourses,
            self::ManagePrograms,
            self::ManageResources => [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager],
            self::ViewUsers,
            self::ManageAcademicPeriods,
            self::ViewPermissionMatrix => [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager],
            self::UpdateOrganization,
            self::ManageFeatures,
            self::ManageMembers,
            self::CreateInvitation,
            self::CancelInvitation,
            self::CreateUser,
            self::ResetUserPassword,
            self::UpdateUserMobile,
            self::ManageRoleAssignments,
            self::ViewAudit,
            self::ExportAudit => [SystemRole::Owner, SystemRole::Administrator],
        };
    }

    /**
     * Whether platform staff holding an active support grant have this
     * permission (PRV-16): viewing only, never a change, an export or any
     * learner content. Every new permission must be classified here.
     */
    public function isSupportViewable(): bool
    {
        return match ($this) {
            self::ViewUsers,
            self::ViewPermissionMatrix,
            self::ViewAudit => true,
            self::UpdateOrganization,
            self::ManageAcademicPeriods,
            self::ManageFeatures,
            self::ManageMembers,
            self::CreateInvitation,
            self::CancelInvitation,
            self::CreateUser,
            self::ResetUserPassword,
            self::UpdateUserMobile,
            self::ManageRoleAssignments,
            self::ManageRoles,
            self::ViewCourses,
            self::AuthorCourses,
            self::ManageCourses,
            self::PublishCourses,
            self::ManagePrograms,
            self::ViewResources,
            self::AuthorResources,
            self::ManageResources,
            self::ExportAudit => false,
        };
    }

    /**
     * The fixed read-only set of a support visit.
     *
     * @return list<self>
     */
    public static function supportViewSet(): array
    {
        return array_values(array_filter(self::cases(), fn (self $permission) => $permission->isSupportViewable()));
    }

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::UpdateOrganization => 'Update the organization',
            self::ManageAcademicPeriods => 'Manage academic periods',
            self::ManageFeatures => 'Manage features',
            self::ManageMembers => 'Manage members',
            self::CreateInvitation => 'Send invitations',
            self::CancelInvitation => 'Cancel invitations',
            self::ViewUsers => 'View users',
            self::CreateUser => 'Create users',
            self::ResetUserPassword => 'Reset user passwords',
            self::UpdateUserMobile => 'Correct user mobile numbers',
            self::ManageRoleAssignments => 'Manage role assignments',
            self::ManageRoles => 'Manage roles',
            self::ViewPermissionMatrix => 'View the permission matrix',
            self::ViewCourses => 'View courses',
            self::AuthorCourses => 'Author courses',
            self::ManageCourses => 'Manage courses',
            self::PublishCourses => 'Publish courses',
            self::ManagePrograms => 'Manage programs',
            self::ViewResources => 'View the resource library',
            self::AuthorResources => 'Add resources',
            self::ManageResources => 'Manage resources',
            self::ViewAudit => 'View audit history',
            self::ExportAudit => 'Export audit history',
        };
    }
}

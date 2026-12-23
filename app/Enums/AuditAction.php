<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The catalogue of audited actions (AUD-01, AUD-06).
 *
 * Values are stable, searchable names; never rename one that has been
 * recorded. A new feature adds its cases here, with a group, a label in
 * lang/en.json and lang/bn.json, and a test that records it.
 */
enum AuditAction: string
{
    // Organization history ----------------------------------------------------
    case OrganizationCreated = 'organization.created';
    case OrganizationRenamed = 'organization.renamed';
    case OrganizationUpdated = 'organization.updated';
    case OrganizationSuspended = 'organization.suspended';
    case OrganizationReactivated = 'organization.reactivated';
    case OrganizationArchived = 'organization.archived';

    case PeriodCreated = 'period.created';
    case PeriodUpdated = 'period.updated';
    case PeriodDeleted = 'period.deleted';

    // Optional modules switched by an organization (ORG-11, AUD-06).
    case FeatureChanged = 'feature.changed';

    // Courses, their categories and programs (CRS-01 to CRS-03, AUD-01).
    case CourseCreated = 'course.created';
    case CourseUpdated = 'course.updated';
    case CourseDeleted = 'course.deleted';
    case CourseCategoryCreated = 'course_category.created';
    case CourseCategoryRenamed = 'course_category.renamed';
    case CourseCategoryDeleted = 'course_category.deleted';
    case ProgramCreated = 'program.created';
    case ProgramUpdated = 'program.updated';
    case ProgramDeleted = 'program.deleted';

    // The inside of a course: modules, lessons and their order (CRS-04 to CRS-06).
    case CourseModuleCreated = 'course_module.created';
    case CourseModuleUpdated = 'course_module.updated';
    case CourseModuleDeleted = 'course_module.deleted';
    case LessonCreated = 'lesson.created';
    case LessonUpdated = 'lesson.updated';
    case LessonDeleted = 'lesson.deleted';
    case CourseOutlineReordered = 'course.outline_reordered';

    // The life of a course (CRS-08, AUD-01).
    case CourseSubmittedForReview = 'course.submitted_for_review';
    case CourseReviewWithdrawn = 'course.review_withdrawn';
    case CourseSentBack = 'course.sent_back';
    case CoursePublished = 'course.published';
    case CourseSuspended = 'course.suspended';
    case CourseResumed = 'course.resumed';
    case CourseArchived = 'course.archived';
    case CourseRestored = 'course.restored';
    case CourseRetired = 'course.retired';

    case ResourceCreated = 'resource.created';
    case ResourceUpdated = 'resource.updated';
    case ResourceSuperseded = 'resource.superseded';
    case ResourceArchived = 'resource.archived';
    case ResourceRestored = 'resource.restored';
    case ResourceDeleted = 'resource.deleted';

    case FileInfected = 'file.infected';
    case FileRejected = 'file.rejected';

    /** Retired: kept so older entries display; never recorded (ROL-13). */
    case MemberRoleChanged = 'member.role_changed';
    case MemberRoleGranted = 'member.role_granted';
    case MemberRoleRevoked = 'member.role_revoked';
    case MemberRemoved = 'member.removed';
    case MemberJoined = 'member.joined';
    case MemberSuspended = 'member.suspended';
    case MemberReinstated = 'member.reinstated';

    case InvitationCreated = 'invitation.created';
    case InvitationResent = 'invitation.resent';
    case InvitationCancelled = 'invitation.cancelled';
    case InvitationAccepted = 'invitation.accepted';
    case InvitationDeclined = 'invitation.declined';

    case UserCreated = 'user.created';
    case UserPasswordReset = 'user.password_reset';
    case UserMobileCorrected = 'user.mobile_corrected';

    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleDeleted = 'role.deleted';

    case AuditExported = 'audit.exported';

    // Platform history: a person's account and security ---------------------
    case SignedIn = 'auth.signed_in';
    case SignInFailed = 'auth.sign_in_failed';
    case SignInLockedOut = 'auth.sign_in_locked_out';
    case SignedOut = 'auth.signed_out';

    case PasswordChanged = 'account.password_changed';
    case PasswordResetByPasscode = 'account.password_reset_by_passcode';
    case InitialPasswordSet = 'account.initial_password_set';
    case MobileChanged = 'account.mobile_changed';
    case AccountDeleted = 'account.deleted';

    case TwoFactorEnabled = 'security.two_factor_enabled';
    case TwoFactorConfirmed = 'security.two_factor_confirmed';
    case TwoFactorDisabled = 'security.two_factor_disabled';
    case RecoveryCodesRegenerated = 'security.recovery_codes_regenerated';
    case PasskeyAdded = 'security.passkey_added';
    case PasskeyRemoved = 'security.passkey_removed';

    case AuditRetentionRun = 'audit.retention_run';

    // Support grants and their use (PRV-16, AUD-06), in the organization's history.
    case SupportRequested = 'support.requested';
    case SupportApproved = 'support.approved';
    case SupportDenied = 'support.denied';
    case SupportCancelled = 'support.cancelled';
    case SupportEnded = 'support.ended';
    case SupportPageViewed = 'support.page_viewed';
    case SupportChangeRefused = 'support.change_refused';

    // Platform staff (ROL-12), in the platform history.
    case PlatformRoleGranted = 'platform.role_granted';
    case PlatformRoleRevoked = 'platform.role_revoked';

    // Failed background jobs (OPS-07), in the platform history.
    case PlatformJobRetried = 'platform.job_retried';
    case PlatformJobForgotten = 'platform.job_forgotten';

    // Platform defaults and locks of optional modules (ORG-11), in the platform history.
    case PlatformFeatureChanged = 'platform.feature_changed';

    public function group(): AuditActionGroup
    {
        return match ($this) {
            self::OrganizationCreated, self::OrganizationRenamed, self::OrganizationUpdated,
            self::OrganizationSuspended, self::OrganizationReactivated, self::OrganizationArchived => AuditActionGroup::Organization,
            self::PeriodCreated, self::PeriodUpdated, self::PeriodDeleted => AuditActionGroup::Periods,
            self::FeatureChanged => AuditActionGroup::Features,
            self::CourseCreated, self::CourseUpdated, self::CourseDeleted,
            self::CourseCategoryCreated, self::CourseCategoryRenamed, self::CourseCategoryDeleted,
            self::ProgramCreated, self::ProgramUpdated, self::ProgramDeleted,
            self::CourseModuleCreated, self::CourseModuleUpdated, self::CourseModuleDeleted,
            self::LessonCreated, self::LessonUpdated, self::LessonDeleted,
            self::CourseOutlineReordered,
            self::CourseSubmittedForReview, self::CourseReviewWithdrawn, self::CourseSentBack,
            self::CoursePublished, self::CourseSuspended, self::CourseResumed,
            self::CourseArchived, self::CourseRestored, self::CourseRetired,
            self::ResourceCreated, self::ResourceUpdated, self::ResourceSuperseded,
            self::ResourceArchived, self::ResourceRestored, self::ResourceDeleted => AuditActionGroup::Curriculum,
            self::FileInfected, self::FileRejected => AuditActionGroup::Files,
            self::MemberRoleChanged, self::MemberRemoved, self::MemberJoined, self::MemberSuspended, self::MemberReinstated => AuditActionGroup::Membership,
            self::InvitationCreated, self::InvitationResent, self::InvitationCancelled, self::InvitationAccepted, self::InvitationDeclined => AuditActionGroup::Invitation,
            self::UserCreated, self::UserPasswordReset, self::UserMobileCorrected => AuditActionGroup::UserAdministration,
            self::RoleCreated, self::RoleUpdated, self::RoleDeleted, self::MemberRoleGranted, self::MemberRoleRevoked => AuditActionGroup::Access,
            self::SignedIn, self::SignInFailed, self::SignInLockedOut, self::SignedOut => AuditActionGroup::Authentication,
            self::PasswordChanged, self::PasswordResetByPasscode, self::InitialPasswordSet, self::MobileChanged, self::AccountDeleted => AuditActionGroup::Account,
            self::TwoFactorEnabled, self::TwoFactorConfirmed, self::TwoFactorDisabled, self::RecoveryCodesRegenerated,
            self::PasskeyAdded, self::PasskeyRemoved => AuditActionGroup::Security,
            self::AuditExported, self::AuditRetentionRun => AuditActionGroup::Audit,
            self::SupportRequested, self::SupportApproved, self::SupportDenied, self::SupportCancelled,
            self::SupportEnded, self::SupportPageViewed, self::SupportChangeRefused => AuditActionGroup::Support,
            self::PlatformRoleGranted, self::PlatformRoleRevoked,
            self::PlatformJobRetried, self::PlatformJobForgotten,
            self::PlatformFeatureChanged => AuditActionGroup::Platform,
        };
    }

    /**
     * Platform actions belong to a person or to the platform, not to one
     * organization, and go to the platform history.
     */
    public function isPlatform(): bool
    {
        return in_array($this->group(), [AuditActionGroup::Authentication, AuditActionGroup::Account, AuditActionGroup::Security, AuditActionGroup::Platform], true)
            || $this === self::AuditRetentionRun;
    }

    /**
     * Also written to the separate security log (SEC-12).
     */
    public function isSecurityEvent(): bool
    {
        return $this->isPlatform() || in_array($this, [
            self::MemberRoleChanged,
            self::MemberRoleGranted,
            self::MemberRoleRevoked,
            self::MemberSuspended,
            self::MemberReinstated,
            self::RoleCreated,
            self::RoleUpdated,
            self::RoleDeleted,
            self::UserPasswordReset,
            self::AuditExported,
            self::FileInfected,
            self::OrganizationSuspended,
            self::OrganizationReactivated,
            self::OrganizationArchived,
            self::SupportApproved,
            self::SupportChangeRefused,
        ], true);
    }

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::OrganizationCreated => 'Organization created',
            self::OrganizationRenamed => 'Organization renamed',
            self::OrganizationUpdated => 'Organization details updated',
            self::PeriodCreated => 'Period created',
            self::PeriodUpdated => 'Period updated',
            self::PeriodDeleted => 'Period deleted',
            self::FeatureChanged => 'Feature switched on or off',
            self::CourseCreated => 'Course created',
            self::CourseUpdated => 'Course updated',
            self::CourseDeleted => 'Course deleted',
            self::CourseCategoryCreated => 'Course category created',
            self::CourseCategoryRenamed => 'Course category renamed',
            self::CourseCategoryDeleted => 'Course category deleted',
            self::ProgramCreated => 'Program created',
            self::ProgramUpdated => 'Program updated',
            self::ProgramDeleted => 'Program deleted',
            self::CourseModuleCreated => 'Module created',
            self::CourseModuleUpdated => 'Module updated',
            self::CourseModuleDeleted => 'Module deleted',
            self::LessonCreated => 'Lesson created',
            self::LessonUpdated => 'Lesson updated',
            self::LessonDeleted => 'Lesson deleted',
            self::CourseOutlineReordered => 'Course outline reordered',
            self::CourseSubmittedForReview => 'Course submitted for review',
            self::CourseReviewWithdrawn => 'Course review withdrawn',
            self::CourseSentBack => 'Course sent back from review',
            self::CoursePublished => 'Course published',
            self::CourseSuspended => 'Course suspended',
            self::CourseResumed => 'Course resumed',
            self::CourseArchived => 'Course archived',
            self::CourseRestored => 'Course restored',
            self::CourseRetired => 'Course retired',
            self::ResourceCreated => 'Resource added',
            self::ResourceUpdated => 'Resource updated',
            self::ResourceSuperseded => 'Resource superseded',
            self::ResourceArchived => 'Resource archived',
            self::ResourceRestored => 'Resource restored',
            self::ResourceDeleted => 'Resource deleted',
            self::FileInfected => 'Uploaded file found infected',
            self::FileRejected => 'Uploaded file rejected',
            self::MemberRoleChanged => 'Member role changed',
            self::MemberRoleGranted => 'Role granted',
            self::MemberRoleRevoked => 'Role revoked',
            self::RoleCreated => 'Role created',
            self::RoleUpdated => 'Role updated',
            self::RoleDeleted => 'Role deleted',
            self::MemberRemoved => 'Member removed',
            self::MemberJoined => 'Member joined',
            self::MemberSuspended => 'Member suspended',
            self::MemberReinstated => 'Member reinstated',
            self::InvitationCreated => 'Invitation sent',
            self::InvitationResent => 'Invitation resent',
            self::InvitationCancelled => 'Invitation cancelled',
            self::InvitationAccepted => 'Invitation accepted',
            self::InvitationDeclined => 'Invitation declined',
            self::UserCreated => 'User created',
            self::UserPasswordReset => 'User password reset',
            self::UserMobileCorrected => 'User mobile number corrected',
            self::AuditExported => 'Audit log exported',
            self::SignedIn => 'Signed in',
            self::SignInFailed => 'Sign-in failed',
            self::SignInLockedOut => 'Sign-in blocked after too many attempts',
            self::SignedOut => 'Signed out',
            self::PasswordChanged => 'Password changed',
            self::PasswordResetByPasscode => 'Password reset with a passcode',
            self::InitialPasswordSet => 'First password set',
            self::MobileChanged => 'Mobile number changed',
            self::AccountDeleted => 'Account deleted',
            self::TwoFactorEnabled => 'Two-factor authentication turned on',
            self::TwoFactorConfirmed => 'Two-factor authentication confirmed',
            self::TwoFactorDisabled => 'Two-factor authentication turned off',
            self::RecoveryCodesRegenerated => 'Recovery codes regenerated',
            self::PasskeyAdded => 'Passkey added',
            self::PasskeyRemoved => 'Passkey removed',
            self::AuditRetentionRun => 'Old audit entries removed',
            self::OrganizationSuspended => 'Organization suspended',
            self::OrganizationReactivated => 'Organization reactivated',
            self::OrganizationArchived => 'Organization archived',
            self::SupportRequested => 'Support access requested',
            self::SupportApproved => 'Support access approved',
            self::SupportDenied => 'Support access denied',
            self::SupportCancelled => 'Support access request cancelled',
            self::SupportEnded => 'Support access ended',
            self::SupportPageViewed => 'Page viewed under support access',
            self::SupportChangeRefused => 'Change refused under support access',
            self::PlatformRoleGranted => 'Platform role granted',
            self::PlatformRoleRevoked => 'Platform role revoked',
            self::PlatformJobRetried => 'Failed job retried',
            self::PlatformJobForgotten => 'Failed job forgotten',
            self::PlatformFeatureChanged => 'Platform feature setting changed',
        };
    }

    /**
     * No longer recorded; old entries still display but it is not offered as
     * a filter.
     */
    public function isRetired(): bool
    {
        return $this === self::MemberRoleChanged;
    }

    /**
     * Actions offered as filters of an organization's history.
     *
     * @return list<self>
     */
    public static function forOrganizations(): array
    {
        return array_values(array_filter(self::cases(), fn (self $action) => ! $action->isPlatform() && ! $action->isRetired()));
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The catalogue of optional modules (ORG-11, spec section 5.1).
 *
 * Fixed and code-defined: nobody adds, renames or removes a flag from a
 * page. Values are stable keys; never rename one that has a stored row or
 * an audit entry.
 *
 * Every method is a match without a default arm, so a new case cannot be
 * added without deciding its label, summary, requirement groups and default.
 *
 * Passkeys have no flag: they are a sign-in factor of the account, used
 * before any organization is known.
 */
enum Feature: string
{
    case LearnerSupportRecords = 'learner-support-records';
    case GuardianAccess = 'guardian-access';
    case SelfRegistration = 'self-registration';
    case EnterpriseIdentity = 'enterprise-identity';
    case SocialSignIn = 'social-sign-in';
    case PeerAssessment = 'peer-assessment';
    case DiscussionForums = 'discussion-forums';
    case DirectMessaging = 'direct-messaging';
    case PackagedContent = 'packaged-content';
    case LtiPlatform = 'lti-platform';
    case StandardsImport = 'standards-import';
    case SisSync = 'sis-sync';
    case LiveClassroom = 'live-classroom';
    case AiFeatures = 'ai-features';
    case Gamification = 'gamification';
    case RetrievalPractice = 'retrieval-practice';
    case OfflineAccess = 'offline-access';
    case MessagingChannels = 'messaging-channels';
    case Commerce = 'commerce';
    case PlanBilling = 'plan-billing';
    case VerifiableCredentials = 'verifiable-credentials';
    case VocationalSuite = 'vocational-suite';
    case AutomationRules = 'automation-rules';
    case RemoteProctoring = 'remote-proctoring';
    case CustomDomain = 'custom-domain';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::LearnerSupportRecords => 'Learner support records',
            self::GuardianAccess => 'Guardian, sponsor and observer access',
            self::SelfRegistration => 'Self-registration and join codes',
            self::EnterpriseIdentity => 'Enterprise sign-in (SSO and SCIM)',
            self::SocialSignIn => 'Social sign-in',
            self::PeerAssessment => 'Peer and self assessment',
            self::DiscussionForums => 'Discussion forums and lesson Q&A',
            self::DirectMessaging => 'Direct messaging',
            self::PackagedContent => 'Interactive and packaged content',
            self::LtiPlatform => 'External tools (LTI 1.3)',
            self::StandardsImport => 'Question and course import',
            self::SisSync => 'Scheduled SIS sync',
            self::LiveClassroom => 'Live classroom integration',
            self::AiFeatures => 'AI features',
            self::Gamification => 'Gamification',
            self::RetrievalPractice => 'Retrieval practice',
            self::OfflineAccess => 'Offline packs and offline attendance',
            self::MessagingChannels => 'SMS and WhatsApp notifications',
            self::Commerce => 'Course fees',
            self::PlanBilling => 'Plan billing',
            self::VerifiableCredentials => 'Verifiable digital credentials',
            self::VocationalSuite => 'Vocational training suite',
            self::AutomationRules => 'Automation rules',
            self::RemoteProctoring => 'Remote proctoring',
            self::CustomDomain => 'Custom domain',
        };
    }

    /**
     * One sentence on what the module adds; also the translation key.
     */
    public function summary(): string
    {
        return match ($this) {
            self::LearnerSupportRecords => 'Support cases and follow-up records for learners, with restricted access.',
            self::GuardianAccess => 'Guardians, sponsors, employers and observers can follow a learner\'s progress.',
            self::SelfRegistration => 'People can register themselves or join with a code.',
            self::EnterpriseIdentity => 'Sign-in through the organization\'s identity provider, with automatic provisioning.',
            self::SocialSignIn => 'Sign-in with a social account.',
            self::PeerAssessment => 'Learners review each other\'s work and their own.',
            self::DiscussionForums => 'Course forums and questions under lessons, with moderation.',
            self::DirectMessaging => 'Private messages between members.',
            self::PackagedContent => 'H5P, SCORM, xAPI and cmi5 content in courses.',
            self::LtiPlatform => 'Launches external learning tools from courses.',
            self::StandardsImport => 'Imports in QTI, Common Cartridge and OneRoster formats.',
            self::SisSync => 'Scheduled roster and grade sync with a student information system.',
            self::LiveClassroom => 'Online meetings created from sessions, with attendance from join logs.',
            self::AiFeatures => 'AI aids for staff and learners, each confirmed by a person.',
            self::Gamification => 'Points, badges, goals and streaks.',
            self::RetrievalPractice => 'Practice quizzes and flashcards.',
            self::OfflineAccess => 'Content packs and attendance that work without a connection.',
            self::MessagingChannels => 'Notifications by SMS and WhatsApp. Sign-in passcodes are always sent.',
            self::Commerce => 'Fees for courses, with payments, invoices and refunds.',
            self::PlanBilling => 'Bills organizations for their plan and applies plan limits.',
            self::VerifiableCredentials => 'Open Badges 3.0 credentials that others can verify.',
            self::VocationalSuite => 'Qualifications, RPL, verification, work-based learning and admissions.',
            self::AutomationRules => 'Rules that send reminders and assign work automatically.',
            self::RemoteProctoring => 'Third-party proctoring and lockdown browser integrations.',
            self::CustomDomain => 'The organization\'s own web address and sender domain.',
        };
    }

    /**
     * The requirement groups of spec section 5.1 that the flag controls.
     *
     * @return list<string>
     */
    public function requirements(): array
    {
        return match ($this) {
            self::LearnerSupportRecords => ['SUP'],
            self::GuardianAccess => ['GDN'],
            self::SelfRegistration => ['REG'],
            self::EnterpriseIdentity => ['SSO-01..SSO-05', 'SSO-08..SSO-11'],
            self::SocialSignIn => ['SSO-06'],
            self::PeerAssessment => ['PAS'],
            self::DiscussionForums => ['FRM'],
            self::DirectMessaging => ['COM-09', 'FRM-11'],
            self::PackagedContent => ['PKG'],
            self::LtiPlatform => ['LTI'],
            self::StandardsImport => ['QCC', 'ROS'],
            self::SisSync => ['ROS'],
            self::LiveClassroom => ['LIV'],
            self::AiFeatures => ['AIG'],
            self::Gamification => ['GAM'],
            self::RetrievalPractice => ['PRA'],
            self::OfflineAccess => ['MOB-06..MOB-12'],
            self::MessagingChannels => ['MSG-05..MSG-08'],
            self::Commerce => ['PAY'],
            self::PlanBilling => ['BIL'],
            self::VerifiableCredentials => ['CRD-13..CRD-20'],
            self::VocationalSuite => ['QUA', 'RPL', 'VER', 'WBL', 'TRN', 'RSC', 'ADM', 'EMP', 'PDT', 'RGR', 'RCT', 'PFO', 'SIG'],
            self::AutomationRules => ['AUT'],
            self::RemoteProctoring => ['AIN-08..AIN-12'],
            self::CustomDomain => ['ORG-12', 'MSG-03'],
        };
    }

    /**
     * The catalogue default, used until the platform or the organization
     * sets the flag. Forums, live classroom and plan billing start off
     * because the facts their spec defaults depend on do not exist yet.
     */
    public function enabledByDefault(): bool
    {
        return match ($this) {
            self::PeerAssessment,
            self::PackagedContent,
            self::LtiPlatform,
            self::StandardsImport,
            self::RetrievalPractice,
            self::OfflineAccess,
            self::AutomationRules => true,
            self::LearnerSupportRecords,
            self::GuardianAccess,
            self::SelfRegistration,
            self::EnterpriseIdentity,
            self::SocialSignIn,
            self::DiscussionForums,
            self::DirectMessaging,
            self::SisSync,
            self::LiveClassroom,
            self::AiFeatures,
            self::Gamification,
            self::MessagingChannels,
            self::Commerce,
            self::PlanBilling,
            self::VerifiableCredentials,
            self::VocationalSuite,
            self::RemoteProctoring,
            self::CustomDomain => false,
        };
    }

    /**
     * Platform-only flags are never listed for, or changed by, an organization.
     */
    public function isPlatformOnly(): bool
    {
        return match ($this) {
            self::PlanBilling => true,
            self::LearnerSupportRecords,
            self::GuardianAccess,
            self::SelfRegistration,
            self::EnterpriseIdentity,
            self::SocialSignIn,
            self::PeerAssessment,
            self::DiscussionForums,
            self::DirectMessaging,
            self::PackagedContent,
            self::LtiPlatform,
            self::StandardsImport,
            self::SisSync,
            self::LiveClassroom,
            self::AiFeatures,
            self::Gamification,
            self::RetrievalPractice,
            self::OfflineAccess,
            self::MessagingChannels,
            self::Commerce,
            self::VerifiableCredentials,
            self::VocationalSuite,
            self::AutomationRules,
            self::RemoteProctoring,
            self::CustomDomain => false,
        };
    }
}

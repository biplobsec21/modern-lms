/*
 * Optional modules as every page sees them (ORG-11; openspec:
 * feature-flags). Shared because the `features` page prop and `useFeature`
 * use the keys outside the feature-flags pages.
 */

/** Keys of the optional modules (`App\Enums\Feature`). */
export type FeatureKey =
    | 'learner-support-records'
    | 'guardian-access'
    | 'self-registration'
    | 'enterprise-identity'
    | 'social-sign-in'
    | 'peer-assessment'
    | 'discussion-forums'
    | 'direct-messaging'
    | 'packaged-content'
    | 'lti-platform'
    | 'standards-import'
    | 'sis-sync'
    | 'live-classroom'
    | 'ai-features'
    | 'gamification'
    | 'retrieval-practice'
    | 'offline-access'
    | 'messaging-channels'
    | 'commerce'
    | 'plan-billing'
    | 'verifiable-credentials'
    | 'vocational-suite'
    | 'automation-rules'
    | 'remote-proctoring'
    | 'custom-domain';

# Proposal: Feature flags

## Why

The spec makes most of the product optional: section 5.1 lists 24 optional modules that are switched per organization by feature flag, and ORG-11 asks for flags at platform, organization and course level, with locks from above and an audit entry for every change. Nothing in the code can answer "is this module on for this organization" yet. Every module from Phase 2 onward needs that answer before its first route is added, so the mechanism has to exist first.

This is the rest of Phase 1 sub-task 1.6. The organization-settings change left feature flags out of scope.

## What Changes

- **Module catalogue.** A fixed, code-defined list of the optional modules in section 5.1, each with a stable key, a label, its requirement groups and its default state. Organizations cannot add to it.
  - The "QTI / Common Cartridge / OneRoster" row carries two defaults, so it becomes two flags: standards import (on) and scheduled SIS sync (off). That gives 25 flags.
  - The "Social sign-in and passkeys" row gets one flag, for social sign-in. Passkeys get none: they belong to the account and are used before any organization is known, and the `accounts-and-authentication` change makes them a core second factor.
  - "Tenant plan billing" is a platform-only flag: organizations never switch it.
  - Three defaults in 5.1 depend on facts the platform cannot know yet, so they start off:
    - discussion forums, until age settings exist (PRV-09);
    - live classroom, until a provider can be connected;
    - tenant plan billing, until billing exists and a hosted deployment's administrator turns it on.
  - The SMS and WhatsApp flag covers notification channels (MSG-05 to MSG-08) only. Sign-in passcodes by SMS are core and are not governed by it.
- **Platform level.** Platform administrators get a "Features" page in the platform console. For each module they set the platform default (on or off) and may lock it. A locked module has the platform's state in every organization, whatever the organization chose.
- **Organization level.** Holders of a new "manage features" permission get a Settings → Features page. It lists the modules that are available, shows each one's state and where it comes from (platform default, the organization's own choice, or a platform lock), and lets them switch an unlocked module on or off.
- **Availability.** A module is "available" once the change that builds it says so. Until then it is off everywhere, the platform page marks it as not built, and organizations do not see it. No module is available when this change lands, so the organization page starts empty.
- **Asking the question.** One service answers whether a module is on for an organization. Around it:
  - a route middleware that answers "not found" when the module is off;
  - a shared page prop listing the modules that are on, with a small hook for navigation and controls.
- **Audit (AUD-06).** A platform change is recorded in the platform history. An organization's change is recorded in that organization's history. Both carry before and after values.
- **Permission catalogue.** "Manage features" goes to the owner and administrator templates.

**Out of scope:**

- course-level flags and organization locks over courses (ORG-11 in part). They need courses, so they come with Phase 2;
- gating anything that exists today. Sign-in, passkeys and second factors stay with the `accounts-and-authentication` change (Phase 1.3);
- per-organization settings that are not modules of section 5.1. Learner-number sign-in, profile photos and the extra roles that need a second factor are organization settings of Phase 1.3, not flags;
- per-organization entitlements set by the platform, plan limits and billing (ORG-10, BIL);
- custom learner fields (ORG-07);
- showing an organization's flags to platform support during a support visit.

## Capabilities

### New Capabilities

- `feature-flags`: the catalogue of optional modules and their defaults; the platform default and lock; the organization's choice; how the state of a module is resolved for an organization; availability; who may change flags at each level; refusing routes of a module that is off (ORG-11 in part, section 5.1).

### Modified Capabilities

- `audit-log`: a new requirement that flag changes are audited, and in which history each one lands (AUD-06). No existing requirement changes.

## Impact

- **Database:** two new tables. `platform_feature_flags` is platform-wide, one row per module the platform has set. `organization_feature_flags` is organization-owned, one row per module an organization has chosen.
- **Backend:**
  - a `Feature` enum (the catalogue) and a `Features` service that resolves state;
  - two Actions, one per level, with form requests, a policy method and two controllers;
  - an `EnsureFeatureEnabled` route middleware;
  - a new `Permission` case and two `AuditAction` cases;
  - a `features` shared prop in `HandleInertiaRequests`.
- **Frontend:** a platform Features page, an organization Features settings page, a `features` feature folder, a `useFeature` hook, navigation entries, and en and bn strings.
- **Tests:** state resolution, both Actions, refusals at both levels, the middleware, the isolation sweep for the new routes and table, the permission-matrix cases and the audit entries.
- **Docs:** a "Feature flags" section in `docs/architecture.md`, including how a later change marks its module available and gates its routes.
- **Deploy:** run the migration, then `lms:sync-permissions` for the new permission.
- **Shared files with Phase 1.3.** Both changes add lines to `Permission`, `AuditAction`, the language files, `routes/organization.php`, `routes/platform.php`, the navigation and `docs/architecture.md`. The additions are independent, and no requirement of one change contradicts the other. Whichever merges second resolves the text overlap and the three joins listed in design.md.

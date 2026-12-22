# Proposal: Accounts and authentication

## Why

Phase 1 sub-task 1.3 (`ACC-01..15`, `SSO-07`) was planned but never proposed. Sign-in and recovery exist, but two-factor authentication is forced only on platform staff, so organization owners and administrators can work with a password alone (ACC-02).

The review also found four defects in merged behaviour:

- An organization administrator can set a temporary password for any member, including one who owns another organization, and then sign in as them. The check compares permissions in the administrator's organization only.
- Anyone can delete their own account at once, even the last active owner of an organization. Their memberships are deleted with it.
- Changing your own password leaves your other sessions signed in (ACC-11).
- Accounts created by an administrator are never verified: nothing shows the person holds the mobile number (ACC-01, ACC-03).

## What exists today

| Requirement | State | Notes |
|---|---|---|
| ACC-01 accept invitations, sign in and out, reset, profile, notification preferences | Partial | All but notification preferences. The number is not verified. |
| ACC-02 mandatory MFA | Partial | Platform console and support view only. Nothing for owners, administrators or privileged roles. No per-organization extra roles. |
| ACC-03 verification and recovery | Partial | Passcode reset and administrator recovery work. No first verification. Only log and null SMS drivers exist. |
| ACC-04, ACC-05 one account, several organizations | Done | `organizations`, `access-control`, `invitations`. |
| ACC-06 profile fields | Partial | Name and email only. Personal language was deferred by `organization-settings`. |
| ACC-07 suspension | Partial | Memberships only. Account suspension was deferred by `memberships-and-invitations` to 1.9, which did not deliver it. |
| ACC-08 activity history | Missing | Security audit log exists; no user-facing history. |
| ACC-09 export and deletion | Missing | Only immediate self-deletion. |
| ACC-10 learner-number sign-in | Missing | |
| ACC-11 sessions | Partial | Password resets end sessions. No list or revoke. |
| ACC-12 MFA per membership | Missing | Deferred by `memberships-and-invitations` to 1.3. |
| ACC-13 view as | Missing | Support view is a different thing: platform staff, organization-wide. |
| ACC-14 external identifiers | Missing | |
| ACC-15 date of birth, minor status | Missing | |
| SSO-07 passkeys | Partial | Register, remove and sign in work. They do not count as a second factor; the package is not pinned or isolated. |

## What Changes

The owner chose to cover all of `ACC-01..15` in this change (2026-12-22).

**Second factor**
- **BREAKING** A second factor is required for platform staff, owners, administrators, any role with export, role-assignment or account-recovery permissions, and any extra role an organization chooses. Without one, the person is sent to set it up before that organization opens. Other organizations stay usable.
- Passkeys count as a second factor alongside authenticator codes. A session must have actually used one; a remembered sign-in is asked again.
- Recovery codes are stored hashed and shown once.
- A lost factor is reset by a platform administrator with a reason, or by an operator command.

**Closing the defects**
- **BREAKING** Organization administrators may reset a password or correct a number only for an account that belongs to their organization alone. Others use the SMS passcode or platform support.
- **BREAKING** Self-service deletion becomes a request that a platform administrator reviews. Approval anonymizes the account and keeps organization records. A last owner cannot be deleted.
- Password, mobile and factor changes end the person's other sessions.
- **BREAKING** Every account verifies its mobile by passcode at its next sign-in before doing anything else.
- A temporary password from an organization administrator can be replaced only with a passcode sent to the account's number.

**Accounts**
- A session list with revoke, and a "recent activity" list separate from the audit log.
- Platform administrators can find an account, suspend and reactivate it, and set a temporary password.
- People can download their own account data.
- Preferred display name, language and time zone; notification preferences.

**Organization member profiles**
- A learner number as a second sign-in identifier, switched on per organization. The mobile number stays required.
- Date of birth or age band, with minor status derived from the organization's adult age.
- National ID, passport and regulator registration numbers, encrypted and permission-restricted.
- Profile photo, switched on per organization.

**View as**
- Owners and administrators can look at their organization as another member. It is read-only, time-limited, shown by a banner and audited.

**Out of scope**
- SSO enforcement, social sign-in (`SSO-01..06`, phase 8.3). ACC-12 covers MFA here.
- Consent, guardian links, retention schedules (`PRV`, phase 7.1).
- Custom learner fields (`ORG-07`), organization data export (`ORG-16`), bulk import.
- Connecting a real SMS provider.
- Password rules (`SEC-02`) and role-based session timeouts (`SEC-05`). Both differ from today's behaviour and need their own change.

## Capabilities

### New Capabilities
- `multi-factor-authentication`: who needs a second factor, accepted factors, when it is asked for, recovery codes and reset (ACC-02, ACC-12, SEC-03, SSO-07).
- `session-management`: seeing and revoking sessions, and which changes end them (ACC-11).
- `account-lifecycle`: account suspension, data download, deletion requests and anonymization (ACC-07, ACC-09).
- `account-profile`: personal preferences, notification preferences and recent activity (ACC-01, ACC-06, ACC-08).
- `member-profiles`: an organization's data about a member: learner number, age, external identifiers, photo (ACC-06, ACC-10, ACC-14, ACC-15).
- `view-as`: read-only viewing of an organization as another member (ACC-13).

### Modified Capabilities
- `mobile-auth`: first verification, learner-number sign-in, suspended accounts, anonymized accounts have no number.
- `user-administration`: administrator recovery is limited to own-only accounts; numbers can be corrected while unverified.
- `platform-administration`: two-factor rule accepts passkeys; console gains accounts.
- `organizations`: personal language and time zone come before the organization's.
- `audit-log`: new account, security, profile and view-as events.
- `tenant-isolation`: the session may also reference an active view-as visit.
- `demo-accounts`: demo personas that need a second factor have one.

## Impact

- **Database:** new tables for recovery codes, member profiles, member identifiers, view-as visits, deletion requests and notification preferences; new columns on `users` and `organizations`; `users.mobile` becomes nullable for anonymized accounts.
- **Backend:** organization middleware, Fortify and passkey hooks, user-administration Actions, new Actions and policies, four new permissions plus view-as.
- **Frontend:** security, profile, sessions and notification settings; step-up, mobile verification and organization sign-in pages; console accounts; member profile and view-as banner.
- **Dependencies:** `laravel/passkeys` pinned. Passkeys need HTTPS, which local `http://lms.test` lacks.
- **Operations:** production needs a working SMS provider before anyone new can finish their first sign-in.
- **Tests:** most existing tests act as privileged users and need a second factor in their setup.
- **Docs:** requirements spec note on ACC-10; `docs/architecture.md`; README; delivery phases (ACC-09 partly delivered here, the rest in 7.1).

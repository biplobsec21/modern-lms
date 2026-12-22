# Design: Accounts and authentication

## Context

See `proposal.md` for the gap table. What shapes the approach:

- Fortify provides password sign-in, TOTP and (through `laravel/passkeys` 0.3.0) passkeys. Its challenge only runs for TOTP, at password sign-in.
- `EnsurePlatformTwoFactor` and `ResolveOrganization::supportVisit` ask "is TOTP confirmed", not "was a factor used".
- Every organization request already passes through `ResolveOrganization`, which checks membership from the database. It is the one place to add per-membership rules.
- `SupportVisit` is an existing model for a read-only visit: refuse non-reads, record pages, clear after the request.
- Sessions use the database driver, so they can be listed and deleted per user. `UserSessions::end()` already does the latter.
- The audit tables already have an `impersonator_id` column.
- Fortify recovery codes are encrypted and re-displayable; SEC-03 wants them hashed.

## Goals / Non-Goals

**Goals:**
- One place that answers "does this person need a second factor here" and one that answers "has this session proved it".
- Organization data about a person stays organization-owned, under the tenancy kernel.
- Stages that can be merged one at a time, defects first.

**Non-Goals:**
- A pluggable authentication-policy engine for SSO. 8.3 extends the policy class when SSO exists.
- A retention engine (7.1). Deletion removes personal data now and keeps records.
- Changing password rules or session lifetimes.

## Decisions

### 1. Session assurance is a session entry, not a user flag
The session stores `{user_id, method, at}` when a factor is proved: Fortify's `ValidTwoFactorAuthenticationCodeProvided`, TOTP confirmation, `PasskeyVerified` (the package already requires user verification) and passkey registration. It is bound to the user id and dies with the session. A remember-cookie sign-in has no entry, so it is asked again.
*Alternative:* force the factor at every sign-in. It would not cover remembered sign-ins or passkey-only accounts, and would burden learners who have no requirement.

### 2. One policy class for "is a factor required"
`SecondFactorPolicy` answers from: platform role; owner or administrator role; any held permission where `Permission::requiresSecondFactor()` is true (`audit:export`, `role:manage`, `role-assignment:manage`, `user:reset-password`, `user:update-mobile`, `user:view-as`, the two identifier permissions); or a role listed in `organization_second_factor_roles`. The match has no default arm, like the other permission matches. This goes beyond the ACC-02 minimum by including account recovery and identifiers, because both reach other people's accounts or sensitive data. Grade-change and credential-revocation permissions join when they exist.
`ResolveOrganization` applies it after membership and before the organization is set, remembered or shared. Account pages build their shared organization data through the same check, so nothing of a locked organization leaks into the shell.
Unmet with no factor redirects to the security page; unmet with a factor redirects to a new step-up page. Writes keep the previous page as the intended address, as `RequireRecentPassword` does.
*Alternative:* a route middleware per protected route. Easy to forget on a new route.

### 3. A factor is TOTP or a passkey
`hasConfirmedTwoFactor()` becomes `hasSecondFactor()`. Removing the last factor stays possible; the next protected request sends the person to set one up. Enrolment, removal, recovery codes, password and mobile change require assurance when a factor exists, applied by route name because several of these are package routes.
*Alternative:* refuse removal of the last factor. It contradicts the current platform behaviour and blocks device replacement.

### 4. Recovery codes move to their own table, hashed
`mfa_recovery_codes(user_id, code_hash, used_at)`, for TOTP and passkey users alike. Codes are random enough for a keyed SHA-256, which allows a direct lookup. Fortify's challenge request and `replaceRecoveryCode()` are overridden so they read this table; its "show codes" endpoint is removed from the UI and returns nothing. A migration hashes existing codes and clears the old column.

### 5. Passkeys behind an adapter, version pinned
`composer.json` requires `laravel/passkeys` at exactly the locked version. Application code uses `App\Support\Auth\Passkeys` (has any, list, remove all, login guard via `authorizeLoginUsing`). An architecture test limits `Laravel\Passkeys` imports to that namespace, the User model and the audit listener (SSO-07).

### 6. Recovery rule lives with the other grant rules
`AccountOwnership::assertSoleTo($target, $organization)`: no platform role, and no membership (any status) or pending invitation elsewhere. It is a named cross-organization read, added to the architecture allow-list, run inside the Action's transaction with the user row locked. Invitations count, because a temporary password would let the administrator accept one. The refusal names no other organization.
*Alternative offered to the owner:* refuse only privileged targets. Rejected, as privilege elsewhere can be granted later.

### 7. Verification is a gate like the temporary password
`EnsureMobileVerified` runs before `EnsurePasswordChanged`, allowing only the verification routes and sign-out. New OTP purpose `verify-mobile`, using the existing limits. Number correction changes from "never signed in" to "not verified", otherwise a mistyped number would lock the person out for good.

A temporary password from an organization administrator also needs a passcode, even on a verified account (accepted by the owner, 2026-12-22). The sole-account rule (decision 6) is checked when the password is set, but the password stays usable: if another organization invites the account afterwards, the administrator who set it can sign in, choose a password of their own and accept (reproduced against task group 1 on 2026-12-22). The holder's phone is the one thing that administrator does not have. `ResetUserPassword` marks the account with `users.password_needs_passcode`, replacing the password clears it, and the proof is a session entry like assurance (decision 1). `mobile_verified_at` is left alone: clearing it would let the administrator correct the number and keep the account for good. The console reset (5.3) does not set the mark, so platform support can still recover someone who has lost their phone.
*Alternative:* ask for the passcode when accepting an invitation. The account would still be in the administrator's hands for anything else that reaches it later, such as a platform role. *Alternative:* expire temporary passwords. It only narrows the window. *Alternative:* remove the organization reset. Simplest, and with the passcode it adds little over "Forgot password".

### 8. Sessions
The list reads the `sessions` table for the signed-in user; a row is addressed by an HMAC of its id. `UserSessions` gains `endOthers()` and `endOne()`, both rotating the remember token and re-issuing the current device's remember cookie if it had one. Because Laravel keeps one remember token per account, ending one session also forgets remembered sign-ins elsewhere. That errs on the safe side.

### 9. Suspension and anonymization
`users.suspended_at/by/reason` is checked in `AuthenticateWithMobile` (after the password matches), the passkey login guard, password reset (silently) and by a web middleware.
Deletion requests are a table with a status. Approval runs one `AnonymizeAccount` Action: name "Deleted account", email and mobile null, random password, factors and sessions removed, role assignments removed, memberships suspended, member profiles, identifiers, photos, invitations, passcodes and notifications deleted, `anonymised_at` set. The row stays, so foreign keys and audit snapshots remain valid; hard deletion also fails today for support requesters.
*Alternative:* a placeholder mobile number. The number is parsed on write and a placeholder could collide; nullable-unique is portable across MariaDB and MySQL.

### 10. Member data is organization-owned
`member_profiles(organization_id, membership_id, learner_number, date_of_birth, age_band, photo_media_file_id)` and `member_identifiers(organization_id, member_profile_id, type, value, value_index, country, expires_on)`, with composite foreign keys. Values use Laravel encryption with a dedicated key (`IDENTIFIER_KEY`), separate from `APP_KEY` so each can rotate; `value_index` is an HMAC for uniqueness. National ID accepts 10, 13 or 17 digits for Bangladesh and 4 to 32 letters and digits for other countries; passport 6 to 9 letters and digits; registration up to 64 characters.
Age and identity are per organization, not per account, so one organization cannot alter what another relies on.
Personal preferences stay on `users` (`display_name`, `locale`, `timezone`).

### 11. Learner sign-in carries the organization in the address
`GET /{organization}/sign-in` is a guest route outside the tenant group. It renders the same form for any slug, so it does not reveal which organizations exist, and posts to Fortify with the slug. A value that parses as a mobile number signs in as today; otherwise it is looked up as a learner number. The throttle key includes the slug. No Fortify username change.
*Alternative:* an "organization code" field on the main page. Worse for learners, who can be given one link.

### 12. View as swaps the user for one request
`view_as_visits(organization_id, actor_id, target_id, reason, expires_at, ended_at)`, its id in the session. `ResolveOrganization` re-checks actor, permission, target and expiry, then sets the request's user to the target without signing in, and clears it afterwards. A `ViewAs` context, like `SupportVisit`, makes `AuditLog` fill `impersonator_id`, refuses writes and exports, hides the organization switcher and invitations, and skips side effects such as remembering the organization. A web middleware keeps every other address closed while a visit is active, apart from ending it and signing out.
*Alternative:* `Auth::login` as the target. It would create a real session for them and fire sign-in events. *Alternative:* keep the actor as user and pass the target to policies; every page builder would need to know.

## Risks / Trade-offs

- [No real SMS provider] → New accounts cannot finish first sign-in in production, and password reset already cannot reach anyone. Choosing a provider is a launch blocker, tracked outside this change.
- [An organization reset now needs the holder's phone] → It no longer helps someone who cannot receive SMS. Platform support's reset is the way back.
- [Shared family phones] → The owner kept the mobile number required, so a learner number is only a second identifier; two children still cannot share a number.
- [Forced setup locks people out] → Recovery codes, platform reset and an operator command.
- [View as leaks cross-organization data through shared props] → Explicit allow-list of shared props during a visit, with a test for a two-organization target.
- [GET requests with side effects during view as] → Writes are also refused at the model layer for the request.
- [Test churn: privileged actors need a factor] → Factory states enrol one for privileged templates and the test `actingAs` helper marks the session; enforcement tests opt out.
- [Passkeys need HTTPS] → Browser checks need `herd secure` or `localhost`; automated tests fake the verification.
- [Large change] → The owner chose to keep it as one change (2026-12-22). Task groups are ordered so each leaves a releasable state and can be built and merged one at a time.
- [Removing a member deletes their profile] → Acceptable while no academic records reference it; enrolment work must revisit.

## Migration Plan

1. Deploy migrations; run `lms:sync-permissions`; set `IDENTIFIER_KEY`.
2. Existing privileged users are sent to set up a factor at their next organization page. Unverified accounts verify at next sign-in, so SMS delivery must work first.
3. Rollback: hashed recovery codes cannot be restored, so affected users regenerate them. Making `mobile` required again needs no anonymized rows. Other migrations reverse normally.

## Open Questions

- Which SMS provider to use. It changes no spec or task here.

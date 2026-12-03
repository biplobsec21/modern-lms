# Proposal

## Why

Phase 1 sub-task 1.7 needs a trustworthy record of who did what, to which record, in which organization (AUD-01..09). Today the application only fires domain events that nothing stores. Some writes (member role change and removal, invitations) happen directly in controllers, where nothing could record them. Every later phase (enrollment transfers, attendance edits, grading, credentials, exports) has to audit its actions, so the recording API and the storage rules must exist before that work starts. The tenancy kernel is now in place, so the log can be organization-scoped from day one.

## What Changes

- **Two append-only audit stores:**
  - an organization audit log (`audit_logs`, organization-owned, under the tenancy kernel);
  - a platform audit log (`platform_audit_logs`, global) for account and sign-in events that belong to a person rather than to one organization.
- **Rejecting changes in the database:** triggers reject every `UPDATE` on both tables. They reject `DELETE` except inside the retention run. The production database account gets no `UPDATE` or `DELETE` grant on them (AUD-03, AUD-07, OPS-13).
- **Tamper evidence:** each entry stores a SHA-256 hash of its content and of the previous entry in the same chain (one chain per organization, one for the platform). A `lms:audit:verify` command reports the first broken link (AUD-07).
- **Recording API:** an `AuditLog` service records entries inside the caller's transaction, so an entry exists exactly when the change it describes is committed. It records:
  - actor, action, subject (type and public id) and organization;
  - an allow-listed before/after change set and an optional reason;
  - the request id, IP address and user agent;
  - empty columns for the impersonator and the support grant, which later phases fill (AUD-02, AUD-08).
  It never stores passwords, tokens, passcodes or secrets.
- **One catalogue of audited actions:** an `AuditAction` enum, so names stay stable and searchable.
- **Events recorded from this change on:**
  - **Organizations:** renamed, created by an operator.
  - **Memberships:** role changed, member removed, joined through an invitation.
  - **Invitations:** created, cancelled, accepted, declined.
  - **User administration:** user created, role changed, password reset by an administrator, mobile number corrected.
  - **Account and security:** sign-in succeeded and failed, sign-out, password changed, password reset by passcode, initial password set, mobile number changed, two-factor enabled, confirmed and disabled, recovery codes regenerated, passkey added and removed, account deleted.
  - **The audit log itself:** exported, retention run (AUD-06).
- **Controllers that write move into Actions:** member role change and removal, invitation create, cancel, accept and decline move into Actions, so "every Action audits" holds. This also removes the last controller from the layering test's `DB` exception list.
- **Organization audit page** (`/{organization}/settings/audit`): filters by date range, actor, action group and subject, shows paging and entry details, and exports the filtered entries as CSV. The export is itself audited. Owners and administrators can open it until custom roles arrive in 1.5 (AUD-04).
- **Retention:**
  - configurable periods per log, defaulting to 24 months for the organization log and 12 months for the platform security log;
  - periods below the 12-month floor are refused (AUD-05, AUD-09);
  - a scheduled `lms:audit:prune` run that records itself.
- **Security log channel:** security events are also written as JSON lines to a separate `security` log channel. This is the start of SEC-12 storage outside the application database.

## Capabilities

### New Capabilities
- `audit-log`: recording, storing, protecting, retaining, viewing and exporting the audit history of organizations and of platform-level account and security events.

### Modified Capabilities

None. The organization, user-administration and authentication behaviors are unchanged; they now also produce audit entries, which the `audit-log` spec defines.

## Impact

- **New code:**
  - migrations for `audit_logs`, `platform_audit_logs` and `audit_chain_heads`, plus the triggers;
  - `app/Support/Audit` (`AuditLog`, the hash chain, redaction), the `AuditAction` enum, and models;
  - console commands `lms:audit:verify` and `lms:audit:prune`;
  - Actions for members and invitations; the audit page with its controller, request and policy method;
  - the frontend `features/audit` folder, the page, translations, and a settings nav entry.
- **Changed code:** `OrganizationMemberController`, `InvitationController`, the existing Actions (each records its entry), the Fortify and passkey event listeners, `OrganizationPermission` (new `audit:view` and `audit:export`, held by owner and admin), `config/tenancy.php` (`platform_audit_logs` and `audit_chain_heads` become global tables), `config/logging.php` and `config/audit.php`.
- **Operations:** the README documents the production grants. The application account needs `INSERT` and `SELECT` only on the audit tables; retention runs under a separate maintenance account. CI keeps using one account.
- **Out of scope:**
  - per-learner disclosure records (AUD-10, arrives with exports in 6.7);
  - audit events of features that do not exist yet (AUD-06 items such as SSO, API clients and AI use), which each later change adds to the catalogue;
  - alerting on security anomalies (SEC-12 monitoring);
  - the dedicated auditor role (1.5).

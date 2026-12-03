# Tasks

## 1. Storage

- [x] 1.1 Add migrations for `audit_logs` (organization-owned, with the keys and indexes from design decision 1), `platform_audit_logs` and `audit_chain_heads`. Add the last two to `config('tenancy.global_tables')`. Verify with `migrate:fresh` on `dev_lms` and `test_lms` and with the isolation schema tests (`php artisan test --group=isolation`).
- [x] 1.2 Add the `BEFORE UPDATE` and `BEFORE DELETE` triggers on both audit tables, with delete allowed only when `@lms_audit_retention = 1`, and drop them in `down()`. Verify with feature tests: an update is refused, a delete is refused, and a delete with the variable set succeeds.
- [x] 1.3 Add `public_id` to `invitations` and route nothing new by it. Verify that the invitation tests still pass and that new invitations get a ULID.
- [x] 1.4 Add the `AuditEntry` and `PlatformAuditEntry` models. Both throw on update and delete; `AuditEntry` uses `BelongsToOrganization`. Verify with model tests and the schema test that checks the trait.

## 2. Recording

- [x] 2.1 Add `config/audit.php` with chain keys by version, retention periods and the export cap, plus `AUDIT_*` entries in `.env.example` (empty) and `phpunit.xml`. Recording refuses to run without a key. Verify with a test that recording without a key throws a clear error.
- [x] 2.2 Add the `AuditAction` enum with dotted values, `group()`, `isSecurityEvent()` and labels in `lang/en.json` and `lang/bn.json`. Verify with a unit test that every case has a group and a label, and that values are unique.
- [x] 2.3 Add `AuditSubject`, `AuditChanges::between()` and redaction of sensitive keys. Verify with unit tests that sensitive keys become `"changed"`, that long values are refused, and that subjects carry type, public id and label.
- [x] 2.4 Add `AuditChain` (canonical form, keyed hash, verification) and `AuditLog::record()` / `recordPlatform()`: chain-head lock, sequence, hash, insert, actor, request id, IP and user agent. Verify with:
  - feature tests: an entry inside a committed Action exists, a rolled-back Action leaves none, and two writes in one request share a request id;
  - unit tests: the verifier finds a tampered entry, a sequence gap and a missing tail.
- [x] 2.5 Add the `security` log channel and mirror every security-event entry to it. Verify with a test using a fake log channel that a failed sign-in writes one structured line without a password.

## 3. Recorded actions

- [x] 3.1 Record from the existing Actions:
  - `RenameOrganization`, `CreateOrganization` and `CreateOrganizationOwner`;
  - `CreateUser`, `ChangeUserRole`, `ResetUserPassword` and `CorrectUserMobile`;
  - `SetInitialPassword`, `ResetPasswordWithOtp` and `ConfirmMobileChange`.
  Verify with `assertAudited()` added to each Action's existing tests, including before/after values and no secrets.
- [x] 3.2 Move member role change and removal into Actions (`ChangeUserRole` for the role, a new `RemoveMember`) and record them; thin `OrganizationMemberController`. Verify that `OrganizationMemberTest` passes with an audit assertion per case, including the denied cases leaving no entry.
- [x] 3.3 Add `CreateInvitation`, `CancelInvitation`, `AcceptInvitation` and `DeclineInvitation`. Each records its entry; the notification is sent after commit. Thin `InvitationController` and remove `KIT_CONTROLLERS_USING_DB` from the layering test. Verify with `InvitationTest`, the new audit assertions and `composer test:arch`.
- [x] 3.4 Register listeners that write platform entries for:
  - sign-in: `Login`, `Logout`, `Failed`, `Lockout`;
  - Fortify two-factor: enabled, confirmed, disabled, recovery codes regenerated;
  - password updated, and passkey registered and deleted;
  - account deletion, recorded before the user is removed.
  Verify with feature tests per event, including password sign-in, passkey sign-in and failed sign-in with the identifier stored and no password.

## 4. Audit page and export

- [x] 4.1 Add `OrganizationPermission::ViewAudit` and `ExportAudit` (owner and admin), the policy methods, the routes `organization.audit.index` and `organization.audit.export`, the filter Form Request, and a controller that returns explicit rows (no numeric ids) in the organization's time zone. Verify with HTTP tests for each filter, for paging, for refusing a member and for an outsider getting 404; the isolation sweep and props tests must pass with no fixture changes.
- [x] 4.2 Add the streamed CSV export: the row cap with a field error, guarding against CSV injection, and recording `audit.exported` with filters and count. Verify with HTTP tests for the file contents, the cap, the protected formula cells and the export entry.
- [x] 4.3 Build the frontend: `features/audit` (filter bar, table with expandable details, export button through `components/form/field.tsx`), `pages/organizations/audit.tsx`, and a settings navigation entry shown only with the permission; regenerate Wayfinder. Verify with `npm run check`, `npm run types:check`, `npm run build` and `check_lang.py` reporting no missing keys.

## 5. Retention and verification commands

- [x] 5.1 Add `lms:audit:verify`. It checks every chain, prints the first broken link, writes head hashes to the security log, and exits non-zero on failure. Schedule it daily. Verify with a command test on clean data and with the unit tests from 2.4.
- [x] 5.2 Add `lms:audit:prune` on the `audit_maintenance` connection. It enforces the 12-month minimum, deletes in chunks, keeps chains verifiable and records `audit.retention_run` with the counts. Schedule it daily. Verify with command tests using time travel: entries older than each period are removed, newer ones are kept, verification still passes, a period below the minimum is refused, and the run's own entry exists.

## 6. Guarding and documentation

- [x] 6.1 Add architecture tests:
  - the audit models and `AuditChain` are used only from `App\Support\Audit`, console commands and the audit controller;
  - every writing Action records an audit entry, with read-only Actions listed.
  Also add a test that scans every entry written during the audit tests for sensitive keys. Verify with `composer test:arch` and the scan test.
- [x] 6.2 Document in `docs/architecture.md`:
  - how to audit a new Action and add a catalogue entry;
  - the production database grants and the maintenance connection;
  - `AUDIT_CHAIN_KEY` backup and rotation;
  - the retention defaults.
  Add a README section on running verify and prune. Verify that the class and command names in the docs match the code.

## 7. Integration check

- [x] 7.1 Run Pint and Larastan, the touched test folders (`tests/Feature/Audit`, `Organizations`, `Users`, `Auth`, `Settings`, `Tenancy`, `tests/Unit`, `tests/Arch`) and `openspec validate audit-trail --strict`. Then in the browser at http://lms.test:
  - rename the demo organization as an administrator;
  - open the audit log and filter for that entry;
  - export the results and check the export entry appears;
  - confirm a member is refused;
  - run `lms:audit:verify` and see every chain intact.

## Workflow follow-up

- Archive the change after review, syncing the `audit-log` spec.
- Next Phase 1 change: roles and permissions (1.5), which adds the auditor role and scoped audit access.

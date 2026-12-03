# Design

## Context

- **Tenancy:** the tenancy kernel is in place (archived change `2026-12-03-tenancy-kernel`). Organization-owned tables carry `organization_id`, use `BelongsToOrganization`, need a unique `(organization_id, id)` key, and are checked by the isolation suite. New global tables must be listed in `config('tenancy.global_tables')`.
- **Request id:** `AssignRequestId` puts a request id in Laravel `Context`, readable with `RequestId::current()`.
- **Where changes happen today:**
  - Actions own their transactions and fire `ShouldDispatchAfterCommit` domain events. Nothing stores those events.
  - Four writes still live in controllers: member role change and removal in `OrganizationMemberController`, and invitation create, cancel, accept and decline in `InvitationController`.
  - Sign-in, two-factor and passkeys run inside Fortify and `laravel/passkeys`. They expose framework events (`Login`, `Logout`, `Failed`, `Lockout`, `TwoFactorAuthentication*`, `RecoveryCodesGenerated`, `PasskeyRegistered`, `PasskeyDeleted`) but no hook inside our transactions.
- **Constraints:**
  - Users are hard-deleted when they delete their account.
  - Invitations are deleted when they are cancelled or declined, and their `code` is a secret link token. They have no public id yet.
  - SQL must stay portable between MariaDB 11.4 (dev and CI) and MySQL 8.4 (target).

## Goals / Non-Goals

**Goals:**
- An entry is committed if and only if the change it describes is committed.
- Removing or rewriting entries needs database privileges the application does not have. Rewriting history without the chain key is detectable.
- One recording call per Action, with no per-feature plumbing, so later phases only add catalogue entries.
- The audit page and export pass the existing isolation suite unchanged: no numeric ids, no cross-organization data.

**Non-Goals:**
- A platform-wide viewer for platform entries (platform console, 1.9).
- An auditor role and scoped audit permissions (1.5).
- Asynchronous exports and per-learner disclosure records (6.7).
- Shipping logs to an external SIEM, and alerting (SEC-12 monitoring). This change only writes the separate log file.

## Decisions

### 1. Two stores and a chain-head table
**`audit_logs`** holds organization entries. It is organization-owned and uses `BelongsToOrganization`, so the kernel's scope, write guards and isolation tests apply. Its columns:
- `id`, `public_id` (ULID), `organization_id` (FK, restrict on delete), `sequence`;
- `action` (string, the enum value);
- `actor_type` (`user` or `system`), `actor_id` (no FK), `actor_public_id`, `actor_name`;
- `subject_type`, `subject_public_id`, `subject_label`;
- `changes` (JSON), `reason` (text), `metadata` (JSON);
- `request_id`, `ip_address` (45 characters), `user_agent` (512 characters, truncated);
- `impersonator_id`, `support_grant_id` (both nullable, filled from 1.9);
- `occurred_at` (`datetime(6)`, UTC), `key_version`, `previous_hash`, `hash`.

Its keys: unique `(organization_id, id)` and `(organization_id, sequence)`, plus indexes `(organization_id, occurred_at)`, `(organization_id, actor_public_id, occurred_at)`, `(organization_id, action, occurred_at)` and `(organization_id, subject_type, subject_public_id)`.

**`platform_audit_logs`** is a global table with the same columns minus `organization_id`. It adds `identifier`, the mobile number as entered on a failed sign-in, normalized when valid and cut to 32 characters.

**`audit_chain_heads`** is global and keyed by `chain` (`org:{id}` or `platform`). It holds `sequence` and `hash` and is the only audit-related table that is ever updated.

Actor and subject keep **snapshots** (public id and display name) and **no foreign keys**. A foreign key with `nullOnDelete` would make deleting an account update audit rows, which the append-only trigger refuses. A `restrict` key would block account deletion.

*Alternative:* one table with a nullable `organization_id`. Rejected: the kernel's trait fills or requires an organization on create, and the scope would hide platform rows behind special cases.

### 2. Recording API: `App\Support\Audit\AuditLog`
- `record(AuditAction $action, ?AuditSubject $subject = null, array $changes = [], ?string $reason = null, array $metadata = [], ?User $actor = null)` writes to the current organization. It throws `NoOrganizationSelected` when there is none.
- `recordPlatform(...)` takes the same arguments plus `?string $identifier` and writes the platform log.
- **Actor:** an explicit actor wins; otherwise the authenticated user; otherwise `system` (console, scheduler, jobs without a user).
- **Request data:** the request id comes from `RequestId::current()`. IP and user agent come from the current request only when running over HTTP.
- **Transaction:** each call runs `DB::transaction()`, which nests as a savepoint inside the Action's transaction. It:
  1. locks the chain head with `SELECT … FOR UPDATE`, inserting it on first use;
  2. computes the next sequence and hash;
  3. inserts the entry and updates the head.

  Rolling back the Action therefore removes the entry too. Locking the head serializes writes per organization, which fits the low write rate of administrative actions.
- **Subjects:** `AuditSubject` is built from a model through `AuditSubject::for($model)`, giving `user`, `organization`, `invitation` or `branch`, its public id and a label. A membership change is recorded with the member (`user`) as subject.

*Alternative:* record from listeners on the existing after-commit domain events. Rejected: the entry would be written in a second transaction after commit, so a crash in between loses it (the goal above), and the listener has no request context when queued. The domain events stay for other consumers.

**Framework events** (Fortify, passkeys, `Login`, `Logout`, `Failed`, `Lockout`) have no other hook, so they are recorded by listeners registered in `AppServiceProvider`, which call `recordPlatform()` synchronously. These events are not part of our transactions, so atomicity is not affected.

### 3. The action catalogue: `App\Enums\AuditAction`
- Each case's value is a stable dotted name, such as `organization.renamed`, `member.role_changed`, `invitation.created`, `user.password_reset`, `auth.sign_in_failed`, `auth.two_factor_enabled` and `audit.exported`.
- Each case has a `group()` (`organization`, `membership`, `invitation`, `user_administration`, `authentication`, `security`, `audit`), which the page filters by.
- Each case has an `isSecurityEvent()` flag that decides the security log mirror (decision 8).
- Labels come from the translation files. Later phases add cases, and the enum is the documented catalogue.

### 4. What goes into `changes`
- Callers pass explicit arrays such as `['role' => ['from' => 'member', 'to' => 'admin']]`, built with `AuditChanges::between($before, $after, only: [...])`. Nobody passes `getDirty()`.
- A redaction step runs on every entry. It replaces the value of any key matching the sensitive list with `"changed"`: `password`, `password_hash`, `remember_token`, `two_factor_secret`, `two_factor_recovery_codes`, `code`, `otp`, `token`, `secret`, `recovery`. It also refuses to store values longer than 1,000 characters.
- Invitations get a `public_id`, so the secret `code` never needs to be stored.
- Mobile numbers are stored as changed values, because AUD-01 needs them for authentication changes. They count as personal data under retention.

### 5. Tamper evidence: keyed hash chain
- **The hash:** `hash = HMAC-SHA256(key[key_version], canonical(entry) || previous_hash)`.
- **The canonical form:** the chain name, sequence, action, actor and subject fields, organization public id, `occurred_at` (ISO-8601 with microseconds), the redacted `changes` and `metadata` (recursively key-sorted, encoded with `JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE`), reason, request id, IP, user agent, impersonator, support grant and `key_version`.
- **Why decode and re-encode:** MySQL's JSON type normalizes stored text and MariaDB keeps it. Verification therefore decodes the stored JSON and re-canonicalizes it, never hashing raw column text.
- **The key:** it comes from `AUDIT_CHAIN_KEY`, a separate secret that is not stored in the database, so someone with database access alone cannot recompute a rewritten chain. `config('audit.keys')` maps versions to keys for future rotation. With no key configured, the application refuses to record, so a misconfiguration is not silent; tests set a key in `phpunit.xml`.
- **`lms:audit:verify`** walks every chain in sequence order. It checks that sequences have no gaps from the oldest remaining entry, that each `previous_hash` equals the previous `hash`, that each hash recomputes, and that the last entry matches the chain head. It prints the first broken link per chain and exits non-zero on any failure. It also writes each chain's head hash to the security log, as an external anchor.

*Alternative:* plain SHA-256 without a key. Rejected: someone with database access could recompute the whole chain after an edit.

*Alternative:* write-once object storage. Deferred to operations: it is heavier, and the chain plus the grants plus the external anchor meet AUD-07's "for example hash chaining".

### 6. Append-only in the database
- **Triggers:** the migrations create `BEFORE UPDATE` and `BEFORE DELETE` triggers on both audit tables.
  - Update: always `SIGNAL SQLSTATE '45000'`.
  - Delete: signals unless the session variable `@lms_audit_retention = 1` is set.
  - Both engines support the same syntax. The migration uses `DB::unprepared()` and drops the triggers in `down()`.
- **In the application:** the `AuditEntry` and `PlatformAuditEntry` models throw on `updating` and `deleting`, so a mistake fails clearly before it reaches SQL.
- **In production (documented in README and `docs/architecture.md`):** the application account has `SELECT, INSERT` on the audit tables and full rights elsewhere. A separate maintenance account, the `audit_maintenance` connection, has `DELETE` for retention. Migrations run under a third, schema-owning account. In dev and CI all three are the same user, and the trigger provides the protection there.
- The session variable gives no real protection against a hostile application account; the grants do. The trigger is defense in depth and makes the behavior testable.

### 7. Retention: `lms:audit:prune`, daily
- `config/audit.php` has `retention.organization_months` (default 24) and `retention.platform_months` (default 12). A period below 12 months makes the command refuse to run and print the minimum. The command also refuses when the export cap or keys are misconfigured.
- On the `audit_maintenance` connection, it sets `@lms_audit_retention = 1` and deletes rows older than each cut-off in chunks of 1,000. Chain heads stay untouched, so verification starts from the oldest remaining entry.
- It then records a platform entry `audit.retention_run` whose metadata holds the cut-offs and the counts per chain (organization public id or `platform`).

### 8. Security log channel
`config/logging.php` gets a `security` channel: daily files at `storage/logs/security.log`, JSON formatter, 400 days. `AuditLog` writes one line there for every entry whose action `isSecurityEvent()`, with the same redacted fields. The verify command writes its head hashes there too.

### 9. Members and invitations move into Actions
- **Member role:** `OrganizationMemberController@update` calls the existing `ChangeUserRole` action, which already enforces the role rules for the users area, so one rule set governs both pages.
- **New Actions in `app/Actions/Organizations`:** `RemoveMember`, `CreateInvitation` (also sends the notification after commit), `CancelInvitation`, `AcceptInvitation` and `DeclineInvitation`. Each records its entry.
- Invitations gain `public_id` in a migration (filled for existing rows). Cancel and decline record before deleting.
- The layering test's `KIT_CONTROLLERS_USING_DB` list becomes empty and is removed.

### 10. The audit page
**Routes** in `routes/organization.php`:
- `GET settings/audit` (`organization.audit.index`): filters in the query string (`from`, `to`, `actor`, `group`, `action`, `subject`), 50 entries per page;
- `POST settings/audit/export` (`organization.audit.export`): a streamed CSV. It is a POST because it writes an audit entry and must not be triggered by a link or prefetch.

**Access:** the policy methods `viewAudit` and `exportAudit` use the new `OrganizationPermission::ViewAudit` and `ExportAudit`, held by owner and admin.

**Dates:** dates are entered in the organization's time zone and converted to UTC for the query. The page shows times in the organization's time zone.

**Rows:** public id, time, actor (name and public id, or "System"), action label and group, subject (type, label, public id), changes, reason, request id and IP. No numeric ids.

**Filters:**
- The actor filter offers current members and accepts any actor public id, so former members can still be found.
- The subject filter takes a public id.

**Export:**
- It refuses with a field error when more than `config('audit.export.max_rows')` entries match (default 10,000).
- Its CSV columns follow the page row, and cells starting with `=`, `+`, `-` or `@` are prefixed with `'`, against CSV injection.
- It records `audit.exported` with the filters and row count.

**Frontend:**
- `resources/js/features/audit/` holds the filter bar, the table with expandable details and the export button, all through `components/form/field.tsx`.
- `pages/organizations/audit.tsx` is the page.
- An "Audit log" item is added to the settings navigation, shown only with the permission.

### 11. Tests
- **Feature tests:**
  - per recorded action, an entry is asserted from the existing Action and HTTP tests through a helper `assertAudited(AuditAction, fn ($entry) => …)`;
  - a rolled-back Action leaves no entry;
  - the redaction list (a test greps every entry written during the run for sensitive keys);
  - the triggers refuse update and delete, and allow delete with the retention variable;
  - verify passes on real data;
  - prune respects the periods and records itself;
  - the page filters, refuses members, and export caps and records itself.
- **Unit tests** on the chain verifier with a tampered entry, a gap and a missing tail. These run in memory, because the triggers stop tampering in the database.
- **Isolation:** the route sweep, props and schema tests pick up the new routes and `audit_logs` automatically. `platform_audit_logs` and `audit_chain_heads` are added to `global_tables`.
- **Architecture:** the audit models and `AuditChain` are used only from `App\Support\Audit`, console commands and the audit controller. Each Action under `app/Actions` that writes calls `AuditLog`, checked by an architecture test listing the Actions that need not (read-only Actions such as `GetOtpResendWait`).

## Risks / Trade-offs

- [Creating triggers on managed MySQL with binary logging needs `SUPER` or `log_bin_trust_function_creators`.] → Migrations run under the schema-owning account. The README documents the setting. The triggers are defense in depth; production relies on the grants.
- [The per-organization chain lock serializes audit writes within one organization.] → Administrative actions are infrequent. If a later feature writes audit entries in bulk (imports), it records one summary entry per batch.
- [`AUDIT_CHAIN_KEY` lost or rotated without a version.] → Entries store `key_version`; old keys stay in `config('audit.keys')` for verification. Losing a key means those entries can no longer be verified, but they are not lost. The README covers key backup.
- [Snapshots keep a deleted user's name and mobile number in the audit log until retention removes them.] → This is the purpose of an audit trail. Data-subject erasure rules for audit data come with the privacy work (PRV), and retention bounds the period.
- [Failed sign-ins for arbitrary numbers can fill the platform log.] → Sign-in is already throttled, a `Lockout` is recorded once per throttle window, and retention bounds the size.
- [Tests and RefreshDatabase.] → Triggers live in migrations, so `migrate:fresh` creates them for `test_lms`. Rows written inside a test transaction roll back normally, because a rollback is not a `DELETE`.

## Migration Plan

1. New migrations add the three tables, the triggers and `invitations.public_id`. There is no production data yet, so no backfill beyond invitations is needed. `migrate:fresh --seed` is fine in development.
2. Add `AUDIT_CHAIN_KEY` to `.env.example` (empty) and `phpunit.xml`, and `AUDIT_*` retention settings to `.env.example`.
3. Deploy order for later environments: create the maintenance account and grants, run migrations, deploy the code, then schedule `lms:audit:prune` and `lms:audit:verify` daily.
4. Rollback: the `down()` methods drop the triggers and tables. Recording calls would then fail, so code and schema roll back together.

## Open Questions

- Whether the default organization retention (24 months) should differ by organization plan. It can become an organization setting in 1.6 without changing this design.

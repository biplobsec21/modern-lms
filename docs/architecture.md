# Application architecture

How code is layered in this app. It implements section 9 of
`docs/reports/LMS final requirements specification.md`; `tests/Arch/LayeringTest.php`
enforces the dependency rules below.

## Request flow

```
Route / Middleware          routes/*.php, app/Http/Middleware
  -> Controller             HTTP orchestration only
       -> Form Request      input shape, normalization, field errors
       -> Policy            may this actor do this? (Gate::authorize)
       -> Action            one user intent; owns the transaction
            -> Domain rule  is the business condition satisfied?
            -> Eloquent     persistence, inside DB::transaction
            -> Event        a completed fact, dispatched after commit
       -> Response          redirect + flash, or Inertia page props
```

## Where each class goes

| Kind | Location | Rules |
| --- | --- | --- |
| Action (use case) | `app/Actions/<Area>/` | One class per user intent, named verb + noun (`RenameOrganization`, `EnrollLearner`). One public `handle()` with typed arguments (actor first), explicit return value. Owns `DB::transaction` and row locks. No `Request`, Inertia or `App\Http`. |
| Domain rule, calculator, value object | `app/Domain/<Area>/` | Pure business logic (`OrganizationNaming`, later `CourseCompletionCalculator`, `EnrollmentCapacityPolicy`). No HTTP, Inertia, session or queries where avoidable. Unit-testable without booting the app. |
| Domain exception | `app/Domain/<Area>/` | Extends `App\Domain\DomainException`; named for the unmet rule (`InvalidOrganizationName`), built through named constructors. The message is the user-facing English text (a translation key). |
| Event | `app/Events/<Area>/` | Past tense (`OrganizationRenamed`). Implements `ShouldDispatchAfterCommit`. Carries IDs and scalars, not models. |
| Authorization policy | `app/Policies/` | "May this actor do it?" only. Business conditions belong in the domain. |
| Form Request | `app/Http/Requests/<Area>/` | Input validation and normalization. Never trusts tenant IDs, roles or ownership from the browser; validates against tenant tables only through `OrganizationRules`. |
| Controller | `app/Http/Controllers/<Area>/` | Authorize, call one Action, choose the response. No `DB::`, no formulas, no mail, no multi-step writes. |
| Page data / DTO | `app/Data/` | Explicit props for Inertia pages (`UserOrganization`, `OrganizationPermissions`). Never serialize whole models. |
| HTTP response helpers | `app/Http/Responses/` | e.g. `DomainExceptionResponse`. |
| Cross-cutting helpers | `app/Support/` | Framework-level utilities with no business meaning (`RequestId`). No `App\Http`, no Inertia. |
| Model | `app/Models/` | Persistence, relationships, casts. Not a home for workflows. A model whose table has `organization_id` uses `BelongsToOrganization`. |

New files in `app/Actions`, `app/Domain` and `app/Support` declare `strict_types=1`.

## Shared building blocks

- **Correlation ID** — `App\Http\Middleware\AssignRequestId` (global, first in the stack)
  accepts a well-formed `X-Request-Id` or generates a UUIDv7, stores it in Laravel
  `Context` as `request_id` (so it appears on every log line and travels to queued jobs)
  and echoes it on the response. Read it with `App\Support\RequestId::current()`.
- **Domain conflicts** — throw a subclass of `App\Domain\DomainException` from a domain
  rule or Action. `bootstrap/app.php` maps it through
  `App\Http\Responses\DomainExceptionResponse`: JSON clients get `409 {"message": ...}`,
  page requests are redirected back with an error toast. Controllers need no try/catch.
  Domain exceptions are expected outcomes and are not reported to the error log.

## Validation vs. policy vs. domain rule

- **Form Request**: is the input well formed? Produces field errors (422 / error bag).
- **Policy**: is this actor allowed? Produces 403.
- **Domain rule**: is the business condition met, whoever asks and by whatever channel
  (HTTP, job, import, console)? Produces a `DomainException`. The Action always enforces
  it; a Form Request may additionally call the same rule to give a field-level error.

## Transactions and events

- The Action opens the transaction; controllers never do.
- Lock the rows you read-then-write (`lockForUpdate`) inside the transaction.
- Events and jobs that depend on written rows dispatch after commit
  (`ShouldDispatchAfterCommit` / `->afterCommit()`), so an outer rollback discards them.
- Back every invariant with a database constraint as well as application code.

## Worked example: update the organization profile

`PATCH {organization}/settings/organization` (`organization.settings.update`)

| Layer | File |
| --- | --- |
| Route + middleware | `routes/organization.php` (`auth`, `ResolveOrganization`), `AssignRequestId` |
| Controller | `app/Http/Controllers/Organizations/OrganizationController.php` → `update()` |
| Form Request | `app/Http/Requests/Organizations/SaveOrganizationRequest.php` |
| Policy | `app/Policies/OrganizationPolicy.php` → `update()` |
| Action | `app/Actions/Organizations/UpdateOrganizationProfile.php` (input `OrganizationProfileData`) |
| Domain rule | `app/Domain/Organizations/OrganizationNaming.php`, `InvalidOrganizationName.php`, `ContactPhone.php`, `InvalidOrganizationProfile.php` |
| Persistence | `app/Models/Organization.php` (row lock + update in a transaction; the slug never changes) |
| Event | `app/Events/Organizations/OrganizationRenamed.php` (after commit) |
| Audit entry | `AuditLog::record()` inside the same transaction: `organization.renamed` for a new name, one `organization.updated` with before and after values for the other fields, nothing when nothing changed |
| Conflict mapping | `app/Http/Responses/DomainExceptionResponse.php`, `bootstrap/app.php` |
| Tests | `tests/Unit/Domain/Organizations/OrganizationNamingTest.php`, `tests/Feature/Organizations/UpdateOrganizationProfileActionTest.php`, `tests/Feature/Organizations/OrganizationProfileHttpTest.php`, `tests/Feature/RequestIdTest.php` |

The domain rule: a new organization's address is derived from its name, so a name must
yield a non-empty slug. The slug is chosen once (`OrganizationSlugs`) and never changes.

## Organizations and tenant isolation

One database holds every organization; each organization-owned row carries
`organization_id` (TEN-01). The kernel lives in `app/Support/Tenancy` and is enforced by
the isolation suite (`tests/Feature/Tenancy`, `tests/Arch/TenancyTest.php`, Pest group
`isolation`), which CI runs as its own release-gate step.

### Addresses and the current organization

- Every organization page lives under `/{organization}/` in `routes/organization.php`,
  with the `auth` and `ResolveOrganization` middleware. Organizations route by `slug`;
  everything else routes by a `public_id` ULID, never the numeric id (TEN-11).
- `ResolveOrganization` runs before route-model binding. It answers **404** to anyone
  who is not an active member (unknown, deleted, outsider and suspended member alike),
  renders "organization not available" with 403 for a suspended or archived
  organization, then selects the organization in `CurrentOrganization`, sets the URL
  default, records it as the person's last organization, and clears it when the
  request ends. Membership is read from the database on every request (TEN-09).
- Opening a different organization than the one the session last held issues a new
  session id (`Session::migrate(true)`), keeping the sign-in and the CSRF token so other
  tabs keep working (SEC-05). Pages within the same organization keep the id.
- `CurrentOrganization` is a scoped binding: empty at the start of each request and
  job. `get()` and `id()` throw `NoOrganizationSelected` when it is empty. Outside
  Support, Http, Jobs and the service provider, code receives the organization as an
  argument instead of reading it.

### Organization-owned models

```php
use App\Support\Tenancy\BelongsToOrganization;

class Branch extends Model
{
    use BelongsToOrganization, HasPublicId;
}
```

The trait adds `OrganizationScope` (every query is confined to the current organization
and **throws** when none is selected), fills `organization_id` on create, and throws
`OrganizationMismatch` when a row of another organization is saved, moved or deleted.

The table needs a unique `(organization_id, id)` key so children can point at it with a
composite foreign key; the database then refuses a reference into another organization
(TEN-06):

```php
$table->foreignId('organization_id')->constrained()->restrictOnDelete();
$table->foreignForOrganization('branch_id', 'branches');
$table->unique(['organization_id', 'id']);
```

A new table without `organization_id` must be added to `config('tenancy.global_tables')`,
or the schema test fails and names it.

### Console commands, seeders and tests

There is no request to select an organization, so select one explicitly:

```php
app(CurrentOrganization::class)->runAs($organization, fn () => /* ... */);
```

In Pest tests, `withinOrganization($organization, fn () => ...)` does the same. Factories
for organization-owned models (`CreatesAcrossOrganizations`) write rows for whichever
organization the test names.

### Working across organizations

`Tenancy::acrossOrganizations(fn () => ...)` lifts the scope inside the callback. It is the
only way to do so, and only the classes on `TENANCY_BYPASS_ALLOWED` in
`tests/Arch/TenancyTest.php` may call it:

| Class | Why |
| --- | --- |
| `UserOrganizations` | a person's active memberships, for the switcher and the landing choice |
| `InvitationCodes` | an invitation found by code, or the invitee's pending invitations, before an organization is chosen; the daily cleanup |
| `FileRetention` | the daily stored-file cleanup; each file is then handled inside its own organization |
| `AccountOwnership` | yes or no: is this account one organization's alone, before its administrator recovers it (ACC-03) |
| `OrganizationDirectory` | the platform console's organization list: names, statuses and counts only |
| `StaffSupportGrants` | a platform staff member's own support grants, across organizations |
| `DemoUserSeeder` | console seeding of the demo organizations |
| `Database\Factories\Concerns` | test factories |

Use it only when the work is genuinely about more than one organization and there is no
request selecting one. Put the query in one small class in `app/Support/Tenancy`, add it
to the allow-list with a reason, and give it a test. `withoutGlobalScope(s)` is never
used.

### Language and time zone of a request

Requirements: "Organization time zone and language apply to its pages" in
`openspec/specs/organizations/spec.md` (ORG-02).

- **Language.** `App\Http\Middleware\SetLocale` runs in the `web` group before
  `HandleInertiaRequests`, so the shared `locale`, `direction` and `translations.{locale}`
  props follow it. It picks, in order:
  1. the organization in the address (the route's `organization` slug), only when the
     signed-in person is an active member of it, so a 404 never reveals another
     organization's language;
  2. the organization in the session (account pages), re-checked through
     `UserOrganizations::activeFor`;
  3. the platform default, `app.locale`.

  It always sets both `app()->setLocale()` and `Carbon::setLocale()`, resetting to the
  default when no organization applies. A personal preference (ACC-06) will slot in
  before step 1. Supported languages are `config('lms.locales')`.
- **Time zone.** Timestamps leave the server as UTC ISO strings. The shared
  `currentOrganization` carries `timezone` and `locale`, and the frontend formats every
  date and time with `useDateFormat()` (`resources/js/hooks/use-date-format.ts`), which
  uses the organization's zone. Calendar days (`YYYY-MM-DD`, such as period dates) go
  through its date-only formatter, which never shifts a day. Never build
  `Intl.DateTimeFormat` or call `toLocaleDateString` elsewhere. Server-side day
  boundaries, such as the audit filters, use the organization's zone.

### Academic periods

`academic_periods` (`App\Models\AcademicPeriod`, ORG-14) is an ordinary
organization-owned table with a unique `(organization_id, id)` key, so later tables
(batches, grade closing) reference a period with a composite foreign key
`(organization_id, academic_period_id)` and can never point into another organization.
Names are unique per organization (`(organization_id, name)`, compared without case),
and check constraints keep `ends_on >= starts_on` and `grades_close_on >= ends_on`; the
`App\Domain\Periods\PeriodDates` rule gives the same checks as field errors. Deleting a
period is unrestricted until something references it: each later reference adds its own
restrict and "in use" check. Managing periods needs "Manage academic periods"
(`period:manage`).

### Memberships and invitations

Requirements: `openspec/specs/invitations/spec.md` and `openspec/specs/organizations/spec.md`
(ORG-05, ORG-06, ACC-04, ACC-05, ACC-07, SEC-04, SEC-05, SEC-16).

- **Invitations are bound to the invitee.** An invitation names an existing account
  (`invitee_id`); `mobile` is the number the inviter typed, kept for display. Accepting
  checks the signed-in account against `invitee_id`, so a forwarded link is useless to
  anyone else. There is no invitation for someone without an account: the administrator
  creates the user instead, and "Add user" with a taken number offers the invitation.
  `App\Support\Invitations\Invitees` decides whether an account can be invited (no
  membership of any status, no pending invitation), for both the form request and the
  `CreateInvitation` action inside its lock.
- **Codes never reach organization pages.** Organization pages and routes name an
  invitation by `public_id` (its route key). The 64-character code travels only in the
  SMS and email to the invitee and in the invitee's own `pendingInvitations` prop
  (`App\Data\PendingInvitation`). Resending (`ResendInvitation`) issues a new code, so
  the old link stops working, and is limited to once a minute per invitation; creating
  and resending share the `invitations` rate limit (10 a minute per person).
- **Notices** go through `OrganizationInvitation` on the SMS channel
  (`App\Notifications\Channels\SmsChannel`, which uses `SmsSender`), plus mail when the
  account has an email address, after the transaction commits.
- **Suspension** (`SuspendMember`, `ReinstateMember`) sets `organization_memberships.status`.
  A suspended member is refused by `ResolveOrganization` and holds no permissions in
  `Access`, but keeps their role assignments, so reinstating needs no new grant. Both
  actions, and `RemoveMember`, lock the two membership rows (`MembershipLocks`) and use
  `Guard::assertCanManageMembership`: never yourself, never someone whose held roles carry
  a permission you lack, whatever their status.

### Queued jobs

Every class in `app/Jobs` implements exactly one contract (an architecture test checks). For
example, a job that works on one organization's data:

```php
final class RecalculateProgress implements OrganizationScopedJob, ShouldQueue
{
    use Dispatchable, Queueable, RunsWithOrganization;

    public function __construct(public string $enrollmentId)
    {
        $this->captureOrganization(); // throws when none is selected
    }
}
```

`RunsWithOrganization` adds the `RestoreOrganizationContext` job middleware, which
selects the captured organization on the worker and clears it afterwards. A job that
touches no organization data (such as `SendOtpSms`) implements `RunsWithoutOrganization`.
Which queue a job runs on, and its tries, backoff and timeout, are covered in "Queues and
scheduled tasks" below.

### Queues and scheduled tasks

Background work runs on Redis (Valkey locally, through `compose.yaml`) under Horizon. The
application refuses to start outside `local` and `testing` with any other queue driver.
Tests use the `sync` driver (and the `database` driver where a test needs the stored
payload). Horizon's own dashboard is off; platform administrators see queue health and
failed jobs at `/platform/queues`.

- **Queues** (`App\Support\Queue\QueueName`), in priority order, one Horizon supervisor each:
  `assessments` (timed attempts and grading the learner is waiting for), `notifications`
  (passcodes, invitations, messages to people), `default` (everything else, such as file
  checks) and `bulk` (imports, exports, reports; low priority, long timeout).
- **Every queued class declares** `#[Queue(QueueName::…)]`, `#[Tries]`, `#[Timeout]` and
  `#[Backoff]` (or a `backoff()` method), as attributes. `tests/Arch/QueueTest.php` checks
  every class under `app/` that implements `ShouldQueue`. Each timeout stays below the Redis
  `retry_after`.
- **After commit:** every connection dispatches after the surrounding transaction commits,
  so a job never runs against rows that were rolled back.
- **Personal data is encrypted:** a job or notification carrying a passcode, a mobile
  number, a name or free text implements `ShouldBeEncrypted`. Every queued notification
  does (the arch test checks). Notifications carry plain values, never organization-owned
  models, because the worker restores them with no organization selected.
- **Organization in the envelope:** `OrganizationScopedJob` jobs get `organization_id` in
  the payload envelope (outside the encrypted command), for the failure log and the queues
  page.
- **Failures:** a job that fails for good stays in `failed_jobs` and writes one
  `queue.job_failed` error log entry with the job, queue, connection, uuid, organization id,
  attempts and exception class, never the payload or the message. Failed jobs and batches
  are pruned after 30 days. Administrators retry or forget them on the queues page, which
  records `platform.job_retried` or `platform.job_forgotten` in the platform history.
- **Jobs stay idempotent:** a retried job may run twice.
- **Scheduled tasks** live in `routes/console.php`. Every entry needs `->onOneServer()` and
  `->withoutOverlapping()` (closures also need `->name()`);
  `tests/Feature/Console/ScheduleTest.php` fails otherwise. `horizon:snapshot` runs every
  five minutes so the queues page can estimate waits.

### Keys, files and validation

- Cache, lock and rate-limit keys for organization data: `OrganizationKeys::cache()`,
  `lock()` and `rateLimit()` (`org:{public_id}:{kind}:{name}`) (TEN-08).
- Stored files: `OrganizationKeys::storagePath('evidence', 'pdf')` gives
  `organizations/{public_id}/evidence/{ulid}.pdf`; file names are always generated.
  Uploads go through the files foundation below, never straight to a disk.
- Validation against a tenant table: `OrganizationRules::exists('branches')` (by
  `public_id`) and `OrganizationRules::unique('branches', 'code')`. A source scan fails
  on `Rule::exists`, `Rule::unique`, `exists:`/`unique:` strings or `DB::table()` naming
  a tenant table anywhere else.

### Stored files (RES-06 to RES-09, SEC-08)

Every upload goes through one path:

1. **Purpose.** `App\Domain\Files\FilePurpose` declares, per kind of upload, its
   folder, accepted types (extension → the media types its content may have), image
   re-encoding and maximum dimension, whether it may be shown inline, and the handler
   that puts a clean file to use. Size limits live in `config('lms.files.limits')`.
   An extension lists more than one type where the detector's answer depends on the
   content (a CSV file with one column is plain text to it). Only images are
   re-encoded: a purpose that also takes documents releases them as uploaded.
2. **Upload checks.** `UploadRules` reads the type from the bytes (`finfo`), refuses
   anything on `UploadPolicy::REFUSED_TYPES` / `REFUSED_EXTENSIONS` (SVG, HTML and
   scripts, executables, macro-enabled office files, archives) before looking at the
   purpose's own list, and requires the extension to match the detected type. A refusal
   is an `UploadRefused` exception; controllers turn it into a field error.
3. **Store.** `App\Actions\Files\StoreUpload` creates a `MediaFile` record (`pending`)
   and, once the record has committed, writes the bytes to the private disk
   (`lms.files.disk`, `FILES_DISK`: `files` locally, `files-s3` with server-side
   encryption when deployed) and queues `CheckStoredFile`.
4. **Check.** The job runs with the file's organization selected and calls
   `CheckFile`: verify size, checksum and type again → scan the bytes as uploaded →
   check image dimensions, then decode and save again with GD (drops EXIF and other
   metadata) → `clean`. Otherwise the file becomes `infected` or `rejected`, loses its
   bytes, and gets a `file.infected` / `file.rejected` audit entry (infected ones also go
   to the security log). A `ScannerUnavailable` leaves the file pending and the job
   retries with backoff (about 2 hours in all).
5. **Use.** When clean, the purpose's `HandlesCleanFile` handler runs (for the logo,
   `ApplyOrganizationLogo`, which only lets the newest upload win).

**Scanner.** `App\Support\Files\Scanning\FileScanner`, chosen by `FILE_SCANNER`:
`clamav` talks to clamd's `INSTREAM` over `CLAMAV_SOCKET` or `CLAMAV_HOST`/`CLAMAV_PORT`;
`local` flags only the EICAR test string. The application refuses to boot in production
unless the driver is `clamav` (`AssertFileScannerIsSafe`). Tests use
`Tests\Support\FakeFileScanner::install()` to queue results.

**Downloads.** The only way to the bytes is `GET /{organization}/files/{file}`
(`organization.files.show`, `signed` middleware). Links come from
`FileUrls::download($organization, $file)`: the expiry is the start of the current
minute plus `lms.files.link_lifetime` (300 s), so a link lives 4 to 5 minutes and the
same link is issued for a whole minute. `MediaFilePolicy::download` requires the same
organization, a clean file whose bytes exist, and the purpose's own rule. Responses
carry `X-Content-Type-Options: nosniff`, `Content-Security-Policy: default-src 'none';
sandbox`, `Cache-Control: private` and are attachments unless the purpose allows inline
display and the type is on `UploadPolicy::INLINE_TYPES`. Laravel's built-in serving of
the local disks is turned off.

**Cleanup.** `lms:files:prune` (daily, 02:15) uses `App\Support\Tenancy\FileRetention`
to delete clean files nothing used after 24 hours, reject files still pending after 7
days, and delete infected and rejected records 30 days after the outcome. Each file is
handled inside its own organization; attached files are never touched.

**Adding a purpose.** Add a `FilePurpose` case (folder, types, flags, handler), its size
limit in `config/lms.php`, its download rule in `MediaFilePolicy::download`, and a
`HandlesCleanFile` handler (`NoCleanFileAction` when the file is used by reference and
nothing changes once it is clean, as for lesson images). Reference the file from the consuming table with a composite
foreign key (`foreignForOrganization('…_media_file_id', 'media_files')`) and set
`attached_at` when it is put to use, so cleanup keeps it.

### Adding an organization route

Put it in `routes/organization.php`. If it introduces a new route parameter, add an
entry to `routeParameterFixtures()` in `tests/Feature/Tenancy/RouteIsolationTest.php`;
the sweep fails and names the route until you do. The sweep then checks that another
organization's address and another organization's records answer 404, and the props
test checks that its page shows nothing of another organization.

## Audit trail

Requirements AUD-01 to AUD-09 and SEC-12; spec `openspec/specs/audit-log/spec.md`.

### Two histories

| Store | Table | Holds | Read by |
| --- | --- | --- | --- |
| Organization history | `audit_logs` (organization-owned, `AuditEntry`) | Organization, membership, invitation and user administration actions, feature choices, curriculum changes, exports | Owners and admins on `{organization}/settings/audit` |
| Platform history | `platform_audit_logs` (`PlatformAuditEntry`) | Sign-in, sign-out, failed and blocked sign-ins, password, mobile, two-factor, passkey and account events, retention runs, platform staff and platform feature settings | Operators (console and database) |

A person's sign-in belongs to them, not to one of their organizations, so it is never
shown in an organization's history. Actor and subject are snapshots (public id, name,
label) without foreign keys, so an entry still reads correctly after the person or
record is renamed or deleted.

### Auditing an Action

1. Add a case to `app/Enums/AuditAction.php` with a dotted value (`area.verb`), its group
   in `group()`, and a label in `label()`. Add the label to `lang/en.json` and
   `lang/bn.json`. Values are stable: never rename one that has been recorded.
2. Inject `App\Support\Audit\AuditLog` into the Action and call it **inside the Action's
   transaction**, after the write:

   ```php
   $this->audit->record(
       $organization,
       AuditAction::MemberRoleChanged,
       AuditSubject::for($target),
       AuditChanges::between(['role' => $previousRole], ['role' => $role]),
       reason: $reason,
       actor: $actor,
   );
   ```

   The entry commits or rolls back with the change, so a failed action leaves no entry.
   Account events use `recordPlatform()`.
3. Pass only what changed. `AuditChanges` stores sensitive keys (password, token, code,
   secret, recovery, two_factor...) as `"changed"`, refuses values over 1,000 characters
   and objects. Name invitations by public id and mobile number, never by their code.
4. Test it: `auditEntries($organization, AuditAction::...)` or `platformAuditEntries()`
   in the Action's test, including a refused case that leaves no entry.
   `tests/Arch/AuditTest.php` fails for a writing Action that never uses `AuditLog`;
   an Action that deliberately records nothing goes on its list with the reason.

Framework and package events (Fortify, passkeys, `Login`, `Failed`, `Lockout`, `Logout`)
are recorded by `app/Listeners/RecordSecurityEvents.php`.

### Append-only storage and tamper evidence

- Triggers on both tables refuse every `UPDATE`, and every `DELETE` unless the session
  set `@lms_audit_retention = 1`. The models also throw on update and delete.
- Each entry carries `sequence`, `previous_hash` and `hash`: an HMAC-SHA256 of its
  canonical content keyed by `AUDIT_CHAIN_KEY` (`AuditChain`). There is one chain per
  organization (`org:{id}`) and one for the platform; `audit_chain_heads` holds each
  chain's last link, locked while an entry is written.
- `php artisan lms:audit:verify` walks every chain and reports the first broken link.

### Production database grants (OPS-13)

The application's database account gets `SELECT, INSERT` on `audit_logs` and
`platform_audit_logs` and nothing more; `audit_chain_heads` needs `SELECT, INSERT,
UPDATE`. Only the maintenance account used by the `audit_maintenance` connection
(`AUDIT_DB_USERNAME` / `AUDIT_DB_PASSWORD`, falling back to the main credentials
locally) gets `DELETE`, and only the retention run uses it:

```sql
GRANT SELECT, INSERT ON lms.audit_logs TO 'lms_app'@'%';
GRANT SELECT, INSERT ON lms.platform_audit_logs TO 'lms_app'@'%';
GRANT SELECT, INSERT, UPDATE ON lms.audit_chain_heads TO 'lms_app'@'%';
GRANT SELECT, DELETE ON lms.audit_logs TO 'lms_audit'@'%';
GRANT SELECT, DELETE ON lms.platform_audit_logs TO 'lms_audit'@'%';
```

### The chain key

- `AUDIT_CHAIN_KEY` is required: recording refuses to run without it. Generate it with
  `openssl rand -base64 32`, keep it in the secret store and back it up with the database
  backups. Without it, the histories can no longer be verified.
- To rotate: move the current key into `AUDIT_CHAIN_PREVIOUS_KEYS` as `version:key`
  (comma-separated for several), set the new key and raise `AUDIT_CHAIN_KEY_VERSION`.
  New entries use the new version; old entries verify with the key of the version they
  store. Never remove a previous key while entries signed with it are kept.

### Retention

| History | Default | Setting |
| --- | --- | --- |
| Organization | 24 months | `AUDIT_RETENTION_ORGANIZATION_MONTHS` |
| Platform | 12 months | `AUDIT_RETENTION_PLATFORM_MONTHS` |

No period below 12 months is accepted: `lms:audit:prune` stops and names the minimum.
The run (`AuditRetention`, daily at 02:30) deletes the oldest entries in chunks on the
`audit_maintenance` connection and records `audit.retention_run` with both cut-off dates
and the number of entries removed from each history. Verification (daily at 03:00)
starts each chain at its oldest remaining entry.

### Security log (SEC-12)

Security events (sign-in, two-factor, passkey, password, role and export events) are
also written after commit as JSON lines to `storage/logs/security-*.log` (channel
`security`, kept `LOG_SECURITY_DAYS`, default 400). Ship that directory to storage
outside the application database. The verify command writes each chain's head hash
there too, so a copy outside the database can be compared later.

### Viewing and exporting

`{organization}/settings/audit` (`organization.audit.index`) lists entries newest first
with filters for dates (the organization's calendar days), actor, area, action and record.
`POST .../settings/audit/export` streams the matching entries as CSV, at most
`AUDIT_EXPORT_MAX_ROWS` (10,000), records `audit.exported` with the filters, and prefixes
cells that a spreadsheet would run as a formula. Both need the `ViewAudit` / `ExportAudit`
permissions (owners and admins).

## Access control

Roles and permissions use `spatie/laravel-permission` with its teams feature (ROL-01 to ROL-13). Requirements: `openspec/specs/access-control/spec.md`.

### The package and its configuration

- `config/permission.php`: `teams` is on and the team column is `organization_id`. `models.role` is `App\Models\Role`, which adds a `public_id` and the `availableIn()` scope.
- `register_permission_check_method` is **off**: `$user->can('audit:view')` is not wired to the package, so every check goes through `Access`.
- `roles` rows without an organization are the shared **system templates**; rows with one are that organization's **custom roles**. Assignments (`model_has_roles`) always carry the organization. `permissions` and `role_has_permissions` are global (`config/tenancy.php` lists the package tables and why).
- The package reads the current team from `App\Support\Access\CurrentOrganizationTeamResolver`, which reads `CurrentOrganization`. Setting a team directly is refused: switch organization with `CurrentOrganization::runAs()`.

### The catalogue and the templates

- `App\Enums\Permission` is the catalogue: each case has a group, a label and the templates that hold it (`heldBy()`), all `match` expressions without a default. `SystemRole` lists the 14 templates.
- `SyncPermissions` (run by a migration and by `herd php artisan lms:sync-permissions`) makes the tables match the code: it creates missing permissions, deletes removed ones and resets each template's permissions. Run the command on every deploy. Never edit these tables by hand; the package caches them, and only its own methods clear the cache.

### Checking and granting

- **`App\Support\Access\Access`** answers "may this person do this here": an active membership first, then the permissions of the roles held in that organization. Policies and page data ask it; it is a scoped singleton, and Actions that change roles flush it.
- **`App\Domain\Access\GrantRules`** holds the rules on plain values: grant only permissions you hold, the owner role only by owners, never act on yourself or on someone holding a permission you lack, never leave an organization without an *active* owner (`MemberRoles::lockOwners()` counts only owners whose membership is active, so suspending, removing or demoting the last active owner is refused), never edit a template or delete a held role. `App\Support\Access\Guard` gathers the values and applies them inside an Action's transaction.
- **`App\Support\Access\MemberRoles`** and **`RoleDefinitions`** read and write assignments and custom roles; Actions in `app/Actions/Access` (`GrantRole`, `RevokeRole`, `CreateRole`, `UpdateRole`, `DeleteRole`) use them and record `access` audit entries.
- An architecture test allows the package's checks and writes (`hasRole`, `assignRole`, `syncPermissions`, …) only in `App\Support\Access` and `App\Actions`.
- Pages get the held permission keys as the shared `permissions` prop, for showing controls only; per-record answers come in a page's `can` prop.

### Acting on another person's account

An account is shared by every organization the person belongs to, so what reaches the
account itself needs more than a permission in one of them.

- A temporary password or a corrected mobile number lets the administrator sign in as the
  person. `ResetUserPassword` and `CorrectUserMobile` therefore also call
  `AccountOwnership::assertSoleTo()`, with the user row locked: no platform role, and no
  membership (any status) or pending invitation elsewhere (ACC-03).
- A change to an account's password or mobile number ends its other sessions and
  remembered sign-ins: `UserSessions::endOthers()` when the person makes it (this device
  stays signed in), `UserSessions::end()` plus a new remember token when someone else
  does (ACC-11). A new Action that replaces a credential does the same.
- Accounts are not deleted by their owner on the spot; support handles it until reviewed
  deletion requests exist (ACC-09).

### Adding a permission

1. Add the case to `Permission` and answer every `match`: group, label, and which templates hold it.
2. Add the label to `lang/en.json` and `lang/bn.json`.
3. Use it in a policy through `Access::allows()`.
4. Run `herd php artisan lms:sync-permissions` (deploys run it too). `tests/Feature/Access/MatrixTest.php` checks every template against every permission.

### Deferred

Branch, course and batch scopes, assignment start and end dates, and permission locks (ROL-04, ROL-05, ROL-11) are not built yet: every role applies to the whole organization.

## Platform staff and support access

Platform staff run the platform, not any one organization (ORG-01, ORG-08, ROL-12, PRV-16, ACC-02). Requirements: `openspec/specs/platform-administration/spec.md` and `openspec/specs/support-access/spec.md`.

### Authority

- `users.platform_role` holds `administrator`, `support` or nothing (`App\Enums\PlatformRole`). It is not an organization role: no spatie role or permission grants it, and it is never mass-assignable. Only an operator changes it, with `herd php artisan lms:platform-staff {mobile} {administrator|support}` or `--revoke`; each change is a platform audit entry (`platform.role_granted`, `platform.role_revoked`).
- `/platform/...` (`routes/platform.php`) needs the role (`EnsurePlatformStaff` answers 404 to everyone else) and confirmed two-factor authentication (`EnsurePlatformTwoFactor` sends staff without it to the security page). Creating an organization, changing its status and requesting support also ask for the password again (`RequireRecentPassword`, which returns to the page the form was on).
- Platform administrators create organizations and suspend, reactivate or archive them (`ChangeOrganizationStatus`, with the allowed moves in `OrganizationStatus::canMoveTo()`). The entry lands in that organization's own history with the administrator as actor. Platform support can only list organizations and request support access.
- Staff land on `/platform` after sign-in. Staff should not hold organization memberships in production; a membership would let them into the organization as an ordinary member, outside any grant.

### Support grant lifecycle

A `SupportGrant` belongs to the organization it opens, and its state comes from its stored status and times (`SupportGrant::state()`):

```
pending --approve--> active --ends_at passes--> expired
   |                   |
   |                   +--owner ends, requester gives up,
   |                   |  organization stops being active--> ended
   +--deny--> denied
   +--requester cancels, organization stops being active--> cancelled
   +--24 h without an answer--> lapsed
```

- `RequestSupportGrant`: staff only, the organization must be active, a reason and 1 to 24 hours, one open grant per person and organization. The organization's active owners are sent `SupportAccessRequested` (SMS, and mail when they have an email) after the commit.
- `ApproveSupportGrant`, `DenySupportGrant`, `EndSupportGrant`: owners only, from Settings → Support access, never on their own request. The clock starts at approval.
- `CancelSupportGrant`: the requester, from `/platform/support`.
- Actions cannot read the current organization, so every grant read and write goes through `App\Support\Platform\SupportGrants`, which takes the organization as an argument.

### Admission

`ResolveOrganization` admits a person without a membership only through `SupportVisit`:

1. platform staff, with an active grant of their own for that organization, else 404 as for any outsider;
2. the organization is active, else the "not available" page;
3. two-factor is confirmed, else the security page.

It then sets the current organization without remembering it for the person, and `Access` gives them `Permission::supportViewSet()` (view users, the permission matrix and the audit history) and nothing else. Any request other than GET or HEAD is refused with 403 and recorded as `support.change_refused`, a security event. Every page opened is recorded as `support.page_viewed` with the method, route and path. Every entry written during the visit carries `support_grant_id`, and the audit history shows the grant and its reason. The shared `supportVisit` prop drives the banner above every page.

## Feature flags

Optional modules are switched by feature flag (ORG-11, spec section 5.1). Requirements: `openspec/specs/feature-flags/spec.md`.

### The catalogue

- `App\Enums\Feature` is the catalogue: one case per optional module, with a stable kebab-case key (`ai-features`), a label, a one-sentence summary, the requirement groups it controls and its default. Like `Permission`, every method is a `match` without a default. Never rename a key that has a stored row or an audit entry.
- `plan-billing` is platform-only: organizations never see or switch it.
- Passkeys have no flag. They are a sign-in factor of the account, used before any organization is known.
- A flag is for a module of section 5.1 only. A per-organization setting that is not a module (a policy, a profile field) is stored with the organization, not here.

### Stored state and the answer

| Table | Kind | Holds |
| --- | --- | --- |
| `platform_feature_flags` | global (`config/tenancy.php`) | the platform default and lock of a flag |
| `organization_feature_flags` | organization-owned | one organization's own choice |

A row exists only once someone has set the flag. `App\Support\Features\Features` answers for an organization passed as an argument, in the order held by `App\Domain\Features\FeatureResolution`:

1. off when the module is not **available** (see below);
2. the platform's state when the platform **locked** the flag;
3. the organization's own choice;
4. the platform default;
5. the catalogue default.

`Features` is a scoped singleton, like `Access`: it reads each table once per request or job and caches nothing between requests, so a change applies on the next request. `SetPlatformFeature` and `SetOrganizationFeature` (in `app/Actions/Features`) are the only writers; each records an audit entry (`platform.feature_changed` in the platform history, `feature.changed` in the organization's) and flushes the service. Setting what is already in force changes and records nothing.

### Who changes a flag

- **Platform administrators**, on `/platform/features`: the default and the lock of every flag, built or not. The write needs a recently confirmed password. Platform support gets 404.
- **Holders of `feature:manage`** (owner and administrator templates), on `{organization}/settings/features`: the available flags that are not platform-only. A locked flag is shown read-only and a change to it is refused as a domain conflict (`FeatureLocked`). The organization's earlier choice is kept under a lock and applies again when the lock is removed.

### Switching a module on in a later change

No optional module exists yet, so `lms.features.available` in `config/lms.php` is empty and every module is off. The change that builds a module does three things:

1. Add the module's key to `lms.features.available`. The list is written in the config file and never read from the environment.
2. Put the `feature` middleware on every route of the module, inside the `{organization}` group:

   ```php
   Route::get('forums', [ForumController::class, 'index'])
       ->middleware('feature:discussion-forums')
       ->name('organization.forums.index');
   ```

   `EnsureFeatureEnabled` answers 404 while the module is off for the organization in the address, whatever the person may do. It throws on a route without an organization.
3. Show the module's links and controls only when it is on: `useFeature('discussion-forums')` on the frontend (the shared `features` prop lists the keys that are on for the current organization).

Code that reaches the module without a route (a job, a scheduled command, an Action called from another module) asks `Features::enabled($feature, $organization)` itself. Switching a module off only refuses access; its data stays.

### Deferred

Course-level flags and organization locks over courses (ORG-11 in part) come with courses. Switching a module on for one organization only is an entitlement and belongs to plan billing (ORG-10).

## Curriculum

Courses and programs (CRS-01 to CRS-03). Requirements: `openspec/specs/courses/spec.md` and `openspec/specs/programs/spec.md`.

### Tables

All organization-owned, linked by composite foreign keys (`foreignForOrganization`), so the database refuses a link into another organization.

| Table | Holds |
| --- | --- |
| `courses` | title, code (unique in the organization), description, level, language, duration in minutes, status, category, owner, the latest version, and the open review (who asked, when, the note) |
| `course_outcomes` | ordered outcome statements, each with a public identifier that survives rewording and reordering |
| `course_categories` | the organization's flat list of categories |
| `tags`, `course_tags` | labels shared across the organization, and their links to courses |
| `course_prerequisites` | "this course requires that course" |
| `course_instructors` | people named as instructors |
| `programs` | title, code (its own list, apart from course codes), description, status, sequencing, electives required, owner |
| `program_outcomes` | ordered outcome statements |
| `program_courses` | a program's courses in order, each required or elective |

The inside of a course has its own two tables; see "The outline" below.

A course has a life of its own; see "Lifecycle and versions" below. Every program is still a draft: `ProgramStatus` has one case. Link tables have their own model (`CourseTag`, `CoursePrerequisite`, `CourseInstructor`, `ProgramCourse`), a `Pivot` with `BelongsToOrganization`, and are written through it. Composite foreign keys restrict on delete, so the delete Actions remove children first.

### People

`owner_id` and `course_instructors.user_id` point at `users`, like every other reference to a person. Two rules follow:

- **When saving**, the Action checks eligibility with `MemberRoles::activeMembersHolding()`: a course owner is an active member holding `course:author` or `course:manage`, an instructor one holding `course:view`, a program owner one holding `program:manage`. The same method fills the pickers.
- **When reading**, page data keeps only people who are active members now (`CourseRecords::activeMemberIds()`). A course whose owner has left or is suspended has no owner on its page, and a manager names a new one. Nothing is rewritten when a member is removed, and `Access` already refuses the former member everything.

### Rules and where they live

- `App\Domain\Courses\PrerequisiteGraph`: no course requires itself, directly or through others. `CourseRecords::syncPrerequisites()` reads the organization's links with a row lock before asking it.
- `App\Domain\Courses\CourseRules`: the limits (30 outcomes, 10 tags, 20 prerequisites, 30 instructors).
- `App\Domain\Programs\ProgramComposition`: one or more courses, each once, and no more electives required than the program has.
- `App\Support\Courses\CourseRecords` and `App\Support\Programs\ProgramRecords` hold the checks and writes shared by the create and update Actions (free code, same-organization references, eligible people, syncing the lists). They sit in `App\Support` because they write without recording an entry themselves: the calling Action records it.
- Prerequisites, sequencing and completion rules are **stored only**. Enrollment (Phase 3) and completion (Phase 5) will enforce them.

### Who may do what

Five permissions in the Curriculum group. `CoursePolicy` adds record rules on top of them:

| Ability | Allowed when |
| --- | --- |
| view any course | `course:view` |
| create | `course:author` or `course:manage` |
| author (write this course, whatever its status) | `course:manage`; or `course:author` and the person owns or instructs the course |
| update details, outline and lessons | `author`, and the course is open for editing |
| change instructors | `course:manage`; or `course:author` and the person owns the course |
| delete | the same, and the course was never published |
| submit for review, withdraw a review | `author` (and whoever asked may withdraw) |
| publish, send back, suspend, resume, archive, restore, retire | `course:publish` |
| see the history | `author` or `course:publish` |
| change the owner, manage categories | `course:manage` |

The controller checks `update` first and then, only when the submitted owner or instructors differ from the stored ones, `assignOwner` or `assignInstructors`. Someone who may not change the instructors sends the list as it stands and it is left alone (`CourseData::$instructors` is null). `ProgramPolicy` is simpler: `course:view` to see, `program:manage` for everything else.

`DeleteCourse` refuses with `CourseInUse` while a program contains the course or another course requires it, and with `CourseNotDeletable` once the course has a version.

### The outline

A course is divided into ordered modules, each holding ordered lessons (CRS-04 to CRS-06). Requirements: `openspec/specs/course-outline/spec.md`.

| Table | Holds |
| --- | --- |
| `course_modules` | title, summary and position inside a course |
| `lessons` | title, type, position inside a module, estimated minutes, up to five objectives (JSON), a rich-text body (a JSON document; see "Rich text" below), plain-text instructor guidance, and an address for external link lessons |
| `lesson_images` | which lesson's body uses which image file; a file may be used by several lessons |

- **A lesson's module always belongs to the lesson's course.** Beside the usual composite keys, `lessons (course_id, course_module_id)` points at `course_modules (course_id, id)`, so the database refuses anything else.
- **The course row is the outline's lock.** Every outline Action (`app/Actions/CourseOutline`) starts with `OutlineRecords::lockCourse()`, so two editors cannot interleave writes. The Actions re-read the module or lesson inside that course (`moduleOf()`, `lessonOf()`), and the controllers answer 404 for a module or lesson of another course.
- **Positions** are plain integers without a unique key. `ReorderOutline` rewrites them in one transaction; deleting closes the gap.
- **A saved order must be complete.** `OutlineRules::assertCompleteOrder()` asks the submitted order to name every module and every lesson of the course exactly once. If it does not, someone changed the outline in the meantime: the Action throws `OutlineChanged` and saves nothing. This is the only protection against two editors for now; lesson text gets versions in sub-task 2.4.
- **Lesson types** are `App\Enums\LessonType`. Four of the eight are activities (live session, quiz, assignment, practical): such a lesson is an ordinary row that holds its place and shows `placeholderNotice()` until its phase links the real record. Only an external link lesson keeps a `url`; `OutlineRecords::lessonAttributes()` clears it for every other type.
- **Who may do what.** No permission of its own: `CoursePolicy::view` to see the outline and a lesson, `CoursePolicy::update` for the builder and every write. Instructor guidance is shown on staff pages only and must never be put in learner-facing page data.
- **Attaching content later.** A sub-task that adds content to a lesson (a resource, a video, a quiz) adds its own column or table pointing at `lessons` by composite key; it does not add columns to hold foreign content inline.

### Rich text

Formatted text is a structured document, never HTML (CRS-21). Requirements: `openspec/specs/rich-text/spec.md` and `openspec/specs/lesson-content/spec.md`. The lesson body is the first user; question text and announcements can use the same classes later.

**The document** is the editor's JSON: `{ type: 'doc', content: [...] }`, each part with a `type` and optional `attrs`, `marks` and `content`. `App\Domain\RichText` holds the rules, with no framework calls, so they are unit tested on plain arrays:

| Class | Does |
| --- | --- |
| `DocumentSchema` | the allowed part types, where each may sit, and the marks |
| `DocumentCleaner` | returns a document holding only allowed parts, marks and attributes, or `null` when nothing to read is left |
| `DocumentRules`, `DocumentTooLarge`, `InvalidDocument` | the limits, and the two refusals. Limits refuse; nothing is ever shortened |
| `DocumentText`, `DocumentImages`, `DocumentWalk` | plain text of a document, the files its images name, and a walk over its parts with their paths |
| `AccessibilityCheck`, `Issue` | the authoring check (A11Y-09) and one finding with its path |
| `LinkAddress` | which addresses a link may have; `OutlineRules::assertLink` uses it too |

**Use it through `App\Support\RichText\RichText`**, which adds this installation's settings (the course languages a language mark may name, and the generic link phrases in `lms.rich_text`):

- `RichText::clean($input)` **when saving**, in the Action, and **again when showing**, in the Data class that builds the page prop. The second pass makes a later tightening of the list apply to old content, and covers anything written past the Action. `LessonDetails` shows a stored body that can no longer be read as no content, and reports it.
- `RichText::check($document)` and `RichText::report($issues)` for the accessibility report. It never blocks saving. One implementation serves the lesson page, the edit page and, through `POST courses/{course}/lessons/check`, the editor while the author types.
- `DocumentInput::decode()` in the form request: a form sends the document as JSON text.

The page never receives markup. The viewer builds elements from the parts it knows (see `docs/frontend-conventions.md`), which is a third allow-list in the browser. The editor's extensions and `DocumentSchema` describe the same list in two languages; `tests/Fixtures/RichText/every-part.json` is a document exported from the editor that the cleaner must keep whole, so a difference between the two fails a test.

**Formulas** are stored as LaTeX (`formula` in a line, `formulaBlock` on its own) and rendered to MathML in the browser. The server cannot run the renderer: its check reports empty source and unmatched braces, and the editor adds parse failures.

**Images in a lesson body** point at a stored file by `public_id`, never at an address:

- **Upload:** `POST courses/{course}/lesson-images` (`CoursePolicy::update`) stores the file with `FilePurpose::LessonImage` (PNG, JPEG, WebP, 5 MB, 4,096 pixels). It goes through the same quarantine, scan and re-encoding as every file.
- **Saving a lesson:** `App\Support\Courses\LessonImages::resolve()` accepts only lesson images of the organization that have not failed their check and that the person saving may use (already in this lesson, uploaded by them, or used by a lesson of a course they may view). Anything else is `LessonImageNotUsable`, with one message for "not yours" and "not there". `sync()` then makes `lesson_images` match the body and sets `attached_at`.
- **Who sees one:** `MediaFilePolicy::download` asks `LessonImages::visibleTo()`: the uploader while no lesson uses the file, afterwards whoever passes `CoursePolicy::view` for a course that uses it. `LessonImageStatus` turns that into `ready` with a signed link, `pending`, `refused` or `unavailable` for the page and for `GET courses/{course}/lesson-images`.
- **No longer used:** taking an image out of a body, or deleting its lesson, module or course (`LessonImages::release()`, called before the lessons go), clears `attached_at` once no lesson uses the file, and the daily file cleanup removes it. Revision history (2.4) will have to link revisions here too, or old revisions lose their images.

**Adding rich text to another field:** make the column `json`, cast it to `array`, clean in the Action and in the Data class, record it in the audit snapshot as a canonical string so the entry says "changed" without the content (`OutlineRecords::canonical()`), and decide whether the field may hold images. If it may, it needs its own link table and download rule; a field without images should remove image parts after cleaning.

### Lifecycle and versions

A course is in one of six statuses, and each publication makes a version that never changes (CRS-01, CRS-08, CRS-09, CRS-15). Requirements: `openspec/specs/course-lifecycle/spec.md` and `openspec/specs/course-versions/spec.md`.

**The course is the working copy.** The rows of 2.1 to 2.3 (`courses`, `course_modules`, `lessons`, ...) are what authors edit. Publishing copies them into separate tables, so editing a published course changes nothing that was published:

| Table | Holds |
| --- | --- |
| `course_versions` | number (1, 2, 3 within the course), who published it, when, the note, the course's details as they were, and `content_hash` |
| `course_version_modules`, `course_version_lessons` | the outline and each lesson's content as they were. `module_key` and `lesson_key` are the `public_id` of the working-copy row, so the same lesson has the same key in every version |
| `course_version_images` | the image files the version's lesson bodies name |
| `course_events` | one row per lifecycle step: the move, who, when, the note, the status before and after, the version it made |

- **Versions are relational on purpose.** Enrollment, progress and credentials will point at a version and at a lesson of a version by foreign key (ENR-08, CRD-10). The keys are plain values, not foreign keys, because the working-copy row may be deleted later.
- **A version cannot be changed.** The four version models and `CourseEvent` use `App\Concerns\Immutable`, which throws on update and delete. `App\Support\Courses\CourseVersions::write()` is the only writer. `tests/Arch/ImmutableTest.php` checks both, and the database refuses to delete a course that has a version.
- **One snapshot.** `CourseSnapshot::of($course)` is everything a version holds, as a plain array (bodies cleaned). It is what `PublicationRules` checks, what `CourseVersions` copies, and what `CourseSnapshot::hash()` turns into the `content_hash`. "Unpublished changes" is the working copy's hash differing from the latest version's, so a change that is undone counts as no change. Tags, prerequisites and instructors are not in it.
- **The moves.** `App\Domain\Courses\CourseLifecycle` holds the table of moves (`App\Enums\CourseMove`): given the status, whether a review is open and whether a version exists, it gives the next status or throws `CourseMoveNotAllowed`. One Action per move in `app/Actions/CourseLifecycle`; each locks the course row (`CourseSteps::lock()`), asks the lifecycle, writes the status and the `course_events` row (`CourseSteps::take()`), and records its audit entry. The row lock and the unique `(course_id, number)` make two simultaneous publications produce one version.
- **Review is three columns**, not a status of its own for a published course: `review_requested_by`, `review_requested_at`, `review_note`. The status "in review" belongs to a course that was never published; a published or suspended course with an open review keeps its status, because learners still have its current version. The list filter "in review" therefore reads the columns.
- **Publication checks.** `App\Domain\Courses\PublicationRules::report()` reads the snapshot and a `PublicationFacts` (owner active, images not clean, lessons with accessibility problems) and returns blockers and warnings. `PublicationCheck::for()` gathers the facts. `SubmitCourseForReview` and `PublishCourse` throw `CourseNotReady` with the report, or `NothingToPublish`. **A later sub-task adds its publication rule here**: a code and message in `PublicationReport`, the check in `PublicationRules`, and whatever it needs to know in `PublicationFacts`.
- **Not open for editing** (in review, archived, retired) is refused where the course row is locked: `OutlineRecords::lockCourse()` for every module, lesson and reorder Action, and `UpdateCourse` after its own lock. `CoursePolicy::update` also asks, so the edit pages, the image upload and the draft check answer 403 and the page offers no control.
- **History is not the audit log.** The course page reads `course_events`. Audit entries are pruned on a schedule, and a course's publication history has to last as long as the course. Each step writes both, in the same transaction.
- **Images of versions.** `LessonImages` treats a file as in use while `lesson_images` or `course_version_images` names it, for the file cleanup and for the download rule alike.
- **Page data.** `CourseLifecycleData::for()` gives the course page the status, the open review, the versions, the history (to people who write or publish the course) and `moves`: the moves this viewer may make now. The page offers nothing else. The publication report is an optional prop, loaded when a dialog asks.

### Edit conflicts and lesson revisions

Two people who edit the same record do not overwrite each other silently, and every saved state of a lesson is kept (CRS-15). Requirements: `openspec/specs/edit-conflicts/spec.md` and `openspec/specs/lesson-revisions/spec.md`.

**The change counter.** `courses`, `course_modules` and `lessons` have `lock_version`, starting at 1. It is not called "version": a course's versions are its publications.

- A form sends the counter it loaded as `lock_version`. The form requests use `App\Concerns\CarriesLockVersion`, which requires it for an edit and not for a create.
- `App\Support\Editing\EditLock::assertCurrent($record, $loaded)` throws `App\Domain\Editing\EditConflict` when they differ; `EditLock::bump($record)` adds one. `UpdateCourse`, `UpdateModule` and `LessonSaves::apply()` call the first after they have re-read the record under the course row lock, and the second only when the save changed something. The lock is what makes the comparison safe.
- The check comes after the permission and lifecycle checks, so it never changes who is refused.
- A `null` counter skips the check. That is for code that does not edit a loaded copy (the seeder, tests); a browser cannot leave it out.
- The controllers turn the conflict into a field error on `lock_version`. The redirect back refreshes the props (`lockVersion`, `lastChange`) while the form keeps what was typed; the page then offers the choice (see `docs/frontend-conventions.md`).
- **To protect another record:** add the column, send it with the form, use the trait in the request, and make the two `EditLock` calls in the Action.

**Revisions.** `lesson_revisions` holds a lesson as it was at each save that changed it (title, type, time, objectives, body, guidance, address, who and when); `lesson_revision_images` holds the image files that state names.

- A revision's number is the lesson's counter at that save, so a lesson's `lock_version` is always the number of its newest revision.
- `App\Support\Courses\LessonRevisions::record()` writes one from `CreateLesson` and from `LessonSaves::apply()`, links its images, and removes revisions beyond the newest `LessonRevisions::KEPT` (50). `forget()` deletes the revisions of lessons that are being deleted; `LessonImages::release()` calls it.
- Moving a lesson in the outline keeps no revision: a revision is content, not position.
- `RestoreLessonRevision` is an ordinary save of the revision's content through `LessonSaves::apply()`: it needs the course to be open for editing, it is refused for an out-of-date counter, and it writes a new revision with `restored_from`. Nothing is removed by restoring.
- `LessonImages` counts a file as in use while a lesson, a kept revision or a version names it. An image taken out of a lesson therefore stays until the revisions that had it are no longer kept.
- Reading revisions asks `CoursePolicy::author`; restoring asks `update`.
- Modules and course details have no revisions. A change to a course's details adds a `details_changed` row to `course_events` (`CourseEventType`), with the keys of what changed and no values, so the course's history shows who changed what.

### Audit entries

Curriculum entries carry lists and long text, which `App\Support\Audit\ListChanges` handles: short values as from/to, lists (tags, instructors, prerequisites, program courses) as the names added and removed, and long text (description, outcomes, course order) only as the word "changed". Course and program codes are recorded under `course_code` and `program_code`, because a key named `code` is redacted as a secret (`AuditChanges::SAFE`).

### Expected next

Sub-task 2.4 is complete. Enrollment (Phase 3) and the player (2.8) will point at `course_versions` and `course_version_lessons`. Lesson attachments are the second half of 2.5: they link a lesson to a version of a library resource (see "Resource library" below). The cover image of CRS-02 is still open: it was not part of 2.3, and can now follow the lesson image upload (a file purpose, a column on `courses`, a download rule).

## Resource library

An organization's library of teaching resources (RES-01 to RES-06, RES-10). Requirements: `openspec/specs/resource-library/spec.md`. This is the first half of sub-task 2.5; attaching resources to lessons is the second.

### Tables

| Table | Holds |
|---|---|
| `resources` | The library entry: its kind (`file`, `link`, `reference`), the type the list filters by, the details that describe it whatever its version, who added it, `archived_at`, the change counter, and `current_version_id`. |
| `resource_versions` | One row per file, address or edition the resource has had: number, version label, publication date, ISBN or catalog number, the file (with its name and size copied), the address, the note on what changed, who and when. |
| `resource_tags` | Links to `tags`, which courses share. |

The model is `App\Models\LibraryResource`, not `Resource`: that word is also a PHP type, and Pint rewrites it in doc comments. The table, the routes and the route parameter are still "resource".

A version's number, file and address are written once (`AddResource`, `SupersedeResource`) and never change. **A later feature that refers to library material points at `resource_versions.id`**, and always finds what it referred to. Only the label, publication date and ISBN or catalog number of the *current* version can be corrected, by `UpdateResource`.

### Files

- `FilePurpose::Resource`: PDF, `.docx`, `.xlsx`, `.pptx`, `.txt`, `.csv`, PNG, JPEG and WebP, 25 MB (`lms.files.limits.resource`), never shown inline.
- **Office documents are looked into.** `App\Domain\Files\OfficeDocument::problem()` opens the container and refuses macros (`vbaProject.bin`, macro-enabled content types), ActiveX parts, a container that does not declare the format its name states, more than 2,000 parts, or more than 200 MB when expanded. `UploadRules::check()` calls it, so it runs at upload and again in the background check.
- **Why the container decides, not the detector.** `finfo` names a Word file by its office type only when its parts are stored in the order it expects, and calls it `application/zip` otherwise. A `.docx`, `.xlsx` or `.pptx` that the detector calls an archive is therefore opened, and accepted when its contents declare the right format. Every other archive is refused as before.
- **Not accepted:** `.doc`, `.xls`, `.ppt` (their macros cannot be told from their content), OpenDocument, EPUB, audio and video.
- A version's file has `attached_at` set from the start, so the cleanup keeps it, also when the check refuses it: the version then shows why it cannot be downloaded. `DeleteResource` empties `attached_at`, which hands the files to the cleanup.
- **Download rule** (`MediaFilePolicy`): the person holds `resource:view` and a version refers to the file. The attachments change widens this to people who may read a lesson that uses the file.

### Rules and where they live

| Rule | Where |
|---|---|
| Lengths, the language list, tag limits, a rights note for a file, an ISBN or catalog number for a reference, a web address for a link, a note when superseding | `App\Domain\Resources\ResourceRules` (throws `InvalidResource`, which names its form field) |
| Availability (available, being checked, refused, archived) | `App\Enums\ResourceAvailability::of()`; the list filter is `LibraryResource::scopeAvailability()` |
| Trimming, tag links, the audit snapshot, the row lock | `App\Support\Resources\ResourceRecords` |
| Turning labels into tags without duplicates | `App\Support\Tags\TagNames`, shared with courses |
| An archived resource is not changed or superseded | `UpdateResource`, `SupersedeResource` (throw `ResourceArchived`) |
| Out-of-date copies | `EditLock` in `UpdateResource` and `SupersedeResource`; archiving and restoring bump the counter and need none |

A link's address is stored and shown, never requested by the server.

A request larger than the server accepts (`post_max_size`) is stopped before any controller and before the session starts. `bootstrap/app.php` answers it with a `413` and a message for background requests and for Inertia forms alike; the page shows the message as a toast (`useTooLargeToast`) and keeps the form.

### Who may do what

`resource:view` (owners, administrators, training managers, teachers, assessors), `resource:author` (the same without assessors) and `resource:manage` (owners, administrators, training managers). `LibraryResourcePolicy`: viewing asks `resource:view`; adding asks `resource:author` or `resource:manage`; changing, superseding, archiving, restoring and deleting ask `resource:manage`, or `resource:author` on a resource the person added. None is part of a support visit.

### Rights (RES-10)

The library never says a resource may be shared. A file needs a rights note; every form that uploads a file shows the rights notice; a resource's page shows the rights note beside the download, or says that none was given.

### Demo data

The seeder adds a link and a catalog reference with two versions. It adds no file: storing one needs the organization selected, which only a request or a job may do (`tests/Arch/TenancyTest.php`).

## Tests

- `tests/Unit/Domain/**` — domain rules on the plain PHPUnit test case (no app boot, no DB).
- `tests/Feature/<Area>/<Action>ActionTest.php` — the Action called directly: result,
  database state, event payload, after-commit and rollback behaviour.
- `tests/Feature/<Area>/<Action>HttpTest.php` — the route: allowed, forbidden (wrong role
  and non-member), validation errors, domain conflict, flash/redirect; for pages, the
  component and the exact set of prop keys.
- `tests/Feature/Tenancy/**` — the isolation suite (group `isolation`, a CI release gate).
- `tests/Arch/**` — layering and tenancy rules. Do not add ignore entries to get a new class through.

## Checklist for adding a feature

1. **Migration** — columns, foreign keys, unique indexes, non-null and check constraints;
   `organization_id`, `(organization_id, id)` unique and composite foreign keys for
   organization data.
2. **Model** — relationships, casts, factory; `BelongsToOrganization` for organization
   data. No workflow logic.
3. **Domain rule** in `app/Domain/<Area>/` with a unit test; a `DomainException` subclass
   for each way it can fail.
4. **Action** in `app/Actions/<Area>/` with a feature test that calls it without HTTP:
   transaction, locks, event dispatched after commit.
5. **Permission** — declare it in `App\Enums\Permission` with the templates that hold it
   (see "Access control" above).
6. **Policy** method through `Access::allows()`, with tests for each role, including the denied case.
7. **Form Request** and a thin **controller** method: authorize → call the Action → respond.
8. **Route** under `{organization}` with the right middleware, plus an isolation fixture for
   any new parameter; HTTP feature test (allowed, denied, non-member 404, invalid, conflict).
9. **Page** — explicit props only (`app/Data` for anything non-trivial); assert prop keys.
10. **Audit entry** — the Action calls `AuditLog::record()` (or `recordPlatform()`) inside
   its transaction; add the action to `AuditAction` with a label in both language files.
   See "Audit trail" above.
11. **Optional module** — is the feature part of a module in spec section 5.1? Then gate
   its routes with `feature:<key>`, its links with `useFeature()`, and add the key to
   `lms.features.available` (see "Feature flags").
12. **Queued work** — does the job or notification carry a passcode, a mobile number, a
   name or free text? Then it implements `ShouldBeEncrypted`. Give it its queue, tries,
   backoff and timeout as attributes (see "Queues and scheduled tasks").
12. Run `vendor/bin/pint`, `vendor/bin/phpstan analyse` and `php artisan test`.

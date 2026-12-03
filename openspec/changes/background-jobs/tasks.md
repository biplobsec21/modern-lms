# Tasks

## 1. Local Valkey and Horizon

- [x] 1.1 Add `compose.yaml` with the `valkey` service (`valkey/valkey:8-alpine`, `127.0.0.1:6379`, named volume, append-only), start it with `docker compose up -d valkey`, and install `laravel/horizon` with `herd composer require laravel/horizon` and `herd php artisan horizon:install`.
  Verify:
  - `docker compose ps` shows `valkey` healthy;
  - `herd php artisan tinker --execute="echo Illuminate\Support\Facades\Redis::connection()->ping();"` answers;
  - `composer.json` lists Horizon.

## 2. Queue configuration and boot guard

- [x] 2.1 Set `after_commit => true` on the `redis`, `database` and `sync` connections, Redis `retry_after` to 1900 s, and switch `.env.example` to `QUEUE_CONNECTION=redis` (keep `phpunit.xml` on `sync`). Add the `QueueName` enum (`assessments`, `notifications`, `default`, `bulk`) in `app/Support/Queue` (design decisions 3 and 4).
  Verify with `tests/Feature/Queue/AfterCommitTest.php`:
  - a notification dispatched in a rolled-back transaction is never sent (scenario "Rolled-back invitation");
  - a committed support request queues the owners' notification once (scenario "Committed support request").
- [x] 2.2 Add the boot guard that refuses the `database` or `sync` queue outside `local` and `testing`, beside the existing demo and file-scanner guards (design decision 5).
  Verify with a test like `DemoBootGuardTest`:
  - production and staging with `database` throw with the setting named;
  - `local` and `testing` boot;
  - the real-process test in `DemoBootGuardTest` still starts by passing `QUEUE_CONNECTION=redis`.
- [x] 2.3 Write `config/horizon.php` with the four supervisors from design decision 2 (local and production environments) and `trim.failed` of one day. Turn off the dashboard: a `DenyHorizonDashboard` middleware in `horizon.middleware`, and `Horizon::auth` returning false.
  Verify with a test that `GET /horizon` and `GET /horizon/api/stats` answer 404 for a guest, an organization owner and a platform administrator.

## 3. Job contract

- [x] 3.1 Add `tests/Arch/QueueTest.php`: every class under `app/` implementing `ShouldQueue` carries `#[Queue]` with a `QueueName` value, `#[Tries]`, `#[Timeout]`, and `#[Backoff]` or a `backoff()` method; every queued notification also implements `ShouldBeEncrypted`. The failure message names the class.
  Verify that the test fails on the current code, naming the four classes (scenario "Missing declaration").
- [x] 3.2 Give `CheckStoredFile`, `SendOtpSms`, `OrganizationInvitation` and `SupportAccessRequested` the queue, tries, backoff and timeout attributes from the design decision 3 table, replacing `$tries` properties. Make both notifications implement `ShouldBeEncrypted`.
  Verify:
  - `QueueTest` passes;
  - tests push each class with `Queue::fake()` and assert its queue (scenario "Notification placement");
  - tests read the raw payload pushed to the `database` connection and find neither the passcode, the mobile number, the requester's name nor the reason in it (scenarios "Passcode message" and "Support request notification");
  - existing tests in `tests/Feature/Files`, `Otp`, `Organizations` and `Support` still pass.
- [x] 3.3 Add the organization to the payload envelope with `Queue::createPayloadUsing()` for `OrganizationScopedJob` jobs (design decision 6).
  Verify:
  - a test reads the payload of a queued `CheckStoredFile` and finds `organization_id` outside the command;
  - a `RunsWithoutOrganization` job has none;
  - the isolation group still passes.

## 4. Failed jobs

- [x] 4.1 Add the `Queue::failing` listener that writes one `queue.job_failed` error entry with the job, queue, connection, uuid, organization id, attempts and exception class, and no payload or message (design decision 7).
  Verify with `tests/Feature/Queue/FailedJobTest.php`, using `Log::spy()` and a job that throws on its last try:
  - one entry with the expected fields (scenario "Final failure");
  - a failing `SendOtpSms` entry contains neither the mobile number nor the passcode (scenario "Log entry carries no personal data");
  - a job released for another try writes nothing.
- [x] 4.2 Schedule `queue:prune-failed --hours=720` and `queue:prune-batches --hours=720` daily.
  Verify with a test that seeds `failed_jobs` rows 31 and 29 days old, runs the prune command, and finds only the newer one (scenario "Retention").

## 5. Scheduler guards

- [x] 5.1 Give every entry in `routes/console.php` `->onOneServer()->withoutOverlapping()`, name the invitation closure, and add `horizon:snapshot` every five minutes. Add `tests/Feature/Console/ScheduleTest.php`, which walks `Schedule::events()` and fails with the description of any event missing either guard (scenarios "Two servers" and "Unguarded task").
  Verify:
  - the test passes;
  - it fails when one guard is removed temporarily;
  - `herd php artisan schedule:list` shows the new entries.

## 6. Queues page

- [x] 6.1 Add the `QueueStatus` interface with a Horizon-backed implementation (depth per queue, estimated wait or "not measured yet", workers running) and a fake bound in tests. Add `FailedJobs`, which reads `failed_jobs` (display name, queue, organization slug, failed at, exception class or "Unknown"), paginated 25, newest first (design decision 9).
  Verify with tests covering:
  - the exception-class parser on a normal and a malformed stored exception, which must never return message text;
  - the organization slug lookup;
  - ordering and pagination.
- [x] 6.2 Add the platform audit actions `platform.job_retried` and `platform.job_forgotten` with en/bn labels, and the Actions `RetryFailedJob` and `ForgetFailedJob` (row locked, missing row raises a domain exception, audit entry naming job and uuid).
  Verify with `tests/Feature/Platform/FailedJobActionsTest.php`:
  - retry pushes the payload back onto its own queue, deletes the row and records one entry (scenario "Retry");
  - forget deletes and records one entry (scenario "Forget");
  - a missing row records nothing (scenario "Already gone");
  - no organization history shows these entries;
  - the arch `AuditTest` passes.
- [x] 6.3 Add the `EnsurePlatformAdministrator` middleware (404 for everyone else) and the routes `GET /platform/queues`, `POST /platform/queues/failed/{uuid}/retry` and `DELETE /platform/queues/failed/{uuid}` with a controller that only calls the readers and Actions. Uuids are validated as uuids.
  Verify with `tests/Feature/Platform/QueuesPageTest.php`:
  - an administrator sees queue figures from the fake (scenario "Administrator opens the page");
  - "workers not running" (scenario "Workers stopped");
  - support → 404, owner → 404, guest → sign-in;
  - a failed `SendOtpSms` row shows no mobile number or passcode in the props (scenario "No personal data shown");
  - retry and forget flash messages, including "no longer exists".
- [x] 6.4 Build the page:
  - thin `pages/platform/queues/index.tsx`;
  - `features/platform/components/queue-status-table.tsx` and `failed-jobs-table.tsx`;
  - retry and forget confirm dialogs;
  - a "Queues" sidebar entry for platform administrators only;
  - all strings in `lang/en.json` and `lang/bn.json`.

  Follow the compact dashboard style and `components/form/field.tsx` conventions.
  Verify that `npm run check`, `npm run types:check` and `npm run build` pass, and that `QueuesPageTest` passes with the built manifest.

## 7. Local development and documentation

- [x] 7.1 Make `composer dev` run Horizon instead of `queue:listen`: configure Laravel 13's `artisan dev` process list, or fall back to `npx concurrently` in the script (design decision 10). Update the README with:
  - starting Valkey;
  - the queues, and the rule that jobs declare queue, tries, backoff and timeout;
  - running Horizon and one scheduler entry in production, and `horizon:terminate` on deploy.

  Add a "Queues and scheduled tasks" section to `docs/architecture.md`, link it from the "Queued jobs" section, and add the encryption question to the feature checklist. Update the CLAUDE.md local-environment line for Valkey.
  Verify that `composer dev` starts Horizon against the local Valkey, and that a dispatched `SendOtpSms` is processed (visible in `storage/logs/laravel.log` with `SMS_DRIVER=log`).

## 8. Integration checks

- [x] 8.1 Run:
  - the tests for the touched areas (`tests/Feature/Queue`, `Console`, `Platform`, `Files`, `Otp`, `Organizations`, `Support`, `Demo`, `tests/Arch`);
  - `herd php artisan test --group=isolation`;
  - Pint and Larastan on the changed files;
  - `npm run check`, `types:check` and `build`.

  All must pass.
- [x] 8.2 Browser check:
  - as a throwaway platform administrator on a subdomain, open the queues page with Horizon running and see all four queues;
  - force one failed job (for example a `CheckStoredFile` for a missing scanner with `--tries` exhausted), see it listed without personal data, retry it, then forget another;
  - confirm the platform audit history shows both;
  - confirm a throwaway platform support account gets "not found".

  Clean up afterwards and run `lms:audit:verify`.

## Workflow follow-up

- Archive the change after review, syncing the specs.

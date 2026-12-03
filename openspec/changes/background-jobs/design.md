# Design

## Context

See `proposal.md` (Why) and the specs (`background-jobs`, `platform-administration`).

What exists today:

- **Queue configuration:** `config/queue.php` is the framework default:
  - the database connection, one `default` queue, `after_commit => false`;
  - failed jobs in `failed_jobs` (driver `database-uuids`);
  - `phpunit.xml` sets `QUEUE_CONNECTION=sync`, `CACHE_STORE=array`.
- **Queued classes:**
  - `App\Jobs\Files\CheckStoredFile`: organization-scoped, unique, 8 tries with backoff, no timeout, payload holds only a file id;
  - `App\Jobs\Otp\SendOtpSms`: no organization, encrypted, 3 tries, no timeout;
  - `App\Notifications\Organizations\OrganizationInvitation` and `App\Notifications\Support\SupportAccessRequested`: queued, unencrypted, no limits.
- **Tenancy:** organization-scoped jobs use `RunsWithOrganization`, which stores the organization id on the job and restores it with job middleware (`tenancy-kernel`). An architecture test makes every class in `app/Jobs` implement exactly one of `OrganizationScopedJob` or `RunsWithoutOrganization`.
- **Scheduler:** `routes/console.php` holds four daily tasks:
  - the invitation cleanup is a closure with neither guard;
  - `lms:audit:verify` has no overlap guard;
  - `onOneServer` needs a lock-capable cache, and the `database` cache store has one (`cache_locks`).
- **Local services:**
  - PHP (Herd 8.4) has `redis`, `pcntl` and `posix`;
  - no Redis server runs; MariaDB is in an external Docker project (`backend-mariadb-1`);
  - `composer dev` runs `php artisan dev`, which multiplexes `serve`, `queue:listen`, `pail` and Vite.
- **Framework:** Laravel 13 reads `#[Queue]`, `#[Tries]`, `#[Backoff]` and `#[Timeout]` class attributes on both jobs and queued notifications (`ReadsQueueAttributes`). `#[Queue]` accepts an enum.

## Goals / Non-Goals

**Goals:**
- One declarative place on each queued class for its queue and limits, checked by an architecture test.
- Queue health and failed jobs visible to platform administrators without exposing payloads.
- Tests stay Redis-free and fast.

**Non-Goals:**
- Moving cache, sessions or locks to Redis. The database cache keeps the scheduler locks.
- Horizon's own dashboard, its notifications, tags UI or batches UI.
- Retries in bulk, editing payloads, or per-organization queue views.

## Decisions

### 1. Valkey locally, in the repository's own compose file

- **What:** a `compose.yaml` at the repository root with one service, `valkey` (`valkey/valkey:8-alpine`):
  - bound to `127.0.0.1:6379`, with an append-only volume;
  - started with `docker compose up -d valkey`.

  `.env.example` switches to `QUEUE_CONNECTION=redis`, keeps `REDIS_CLIENT=phpredis`, and adds `REDIS_QUEUE=default`.
- **Why:** MariaDB's compose project lives outside this repository. Putting Valkey here makes the queue reproducible for anyone who clones it. Valkey is the open-source Redis fork OPS-06 names; the protocol is the same.
- **Alternatives:**
  - Herd Pro's Redis service: not everyone has Pro, and it can't be scripted.
  - Keep the database queue locally: the owner chose Docker.

### 2. Horizon as supervisor, dashboard off

- **What:** `laravel/horizon` is installed, with one supervisor per queue in `config/horizon.php`:

  | Supervisor | Queue | Workers (local / production) | Timeout | Balance |
  | --- | --- | --- | --- | --- |
  | `assessments` | `assessments` | 1 / 2–6 | 60 s | auto |
  | `notifications` | `notifications` | 1 / 1–4 | 60 s | auto |
  | `default` | `default` | 1 / 1–4 | 300 s | auto |
  | `bulk` | `bulk` | 1 / 1–2 | 1800 s | simple |

  Each pool serves only its own queue, so a full `bulk` queue cannot slow `notifications` (spec: "Queues are separated by priority").
- **Dashboard off:** Horizon's routes are registered by the package. Its `middleware` config is set to `['web', DenyHorizonDashboard::class]`, a middleware that always answers 404. `Horizon::auth` also returns false, in case the routes are reached another way.
- **Why Horizon without its UI:** it gives process supervision, auto-balancing, `horizon:terminate` on deploy, and the runtime metrics we need to estimate waits. The owner wanted a single, compact console page instead of a second admin UI.
- **Alternatives:**
  - `queue:work` under supervisord: needs per-queue process config in operations and has no metrics for wait estimates.
  - Horizon's dashboard behind the platform gate: rejected by the owner.

### 3. Queue names as an enum; limits as attributes

- **What:** `App\Support\Queue\QueueName`, a string-backed enum: `Assessments`, `Notifications`, `Default`, `Bulk`.
- **Declarations:** every queued class declares its queue and limits as attributes:
  - `#[Queue(QueueName::Notifications)]`, `#[Tries(n)]`, `#[Timeout(s)]`;
  - `#[Backoff(...)]` or a `backoff()` method when the wait depends on the attempt;
  - property-based `$tries` is replaced by the attribute.
- **Initial values:**

  | Class | Queue | Tries | Backoff | Timeout | Encrypted |
  | --- | --- | --- | --- | --- | --- |
  | `CheckStoredFile` | default | 8 | existing ladder | 120 s | no: file id only |
  | `SendOtpSms` | notifications | 3 | existing | 30 s | yes (already) |
  | `OrganizationInvitation` | notifications | 3 | 10, 60, 300 | 30 s | yes (new) |
  | `SupportAccessRequested` | notifications | 3 | 10, 60, 300 | 30 s | yes (new) |

- **Architecture test** (`tests/Arch/QueueTest.php`): every class under `app/` that implements `ShouldQueue` (jobs, notifications, listeners, mailables) must:
  - carry `#[Queue]` with a `QueueName` value, `#[Tries]` and `#[Timeout]`;
  - have `#[Backoff]` or a `backoff()` method;
  - for a notification, also implement `ShouldBeEncrypted`, because notifications are addressed to people.

  For jobs, encryption stays a per-class decision, written in the class's doc comment; the review checklist in `docs/architecture.md` asks for it.
- **Why attributes:** they're readable on the class without running it, so the architecture test can check them by reflection. The constructor `onQueue()` style can't be checked statically.
- **Timeout vs retry:** Redis `retry_after` is set to 1900 s, longer than the longest timeout (1800 s, `bulk`), so a long job is never handed to a second worker while still running.

### 4. After-commit on every connection

`after_commit => true` on the `redis`, `database` and `sync` connections. The `sync` setting matters because tests run there. A test dispatches inside `DB::transaction()` and rolls back, then asserts nothing ran.

Existing explicit `DB::afterCommit()` wrappers (for example in `RequestSupportGrant`) stay. They're harmless and make the intent visible.

### 5. Production guard on the queue driver

A boot check, beside the existing demo and file-scanner guards, refuses to start in any environment other than `local` or `testing` when `queue.default` is `database` or `sync`. It throws with the setting to change.

### 6. Organization in the payload envelope

- **What:** `Queue::createPayloadUsing()` adds `organization_id` to the payload envelope for jobs that implement `OrganizationScopedJob`. It's outside `data.command`, so it's readable even when the command is encrypted.
- **Why:** the failure log entry and the queues page need the organization without decrypting or unserialising the job. TEN-07 also asks for the organization in the payload.
- **Shown as:** the queues page displays the organization's slug, looked up by id in the platform layer; `organization_id` is never sent to the browser.

### 7. Failure handling

- **Listener:** `Queue::failing` writes one `Log::error('queue.job_failed', [...])` entry. It covers jobs that fail for good; a job released for another try doesn't trigger it. Fields:
  - `job` (display name), `queue`, `connection`, `uuid`;
  - `organization_id` (from the envelope), `attempts`;
  - `exception` (class only).

  There is no payload and no message, so the passcode, mobile numbers and names never reach the log.
- **Storage:** failed jobs stay in `failed_jobs`, the system of record. Horizon's own failed-job list in Redis is not used, and its `trim.failed` is short (1 day) so Redis doesn't grow.
- **Pruning:** `queue:prune-failed --hours=720` and `queue:prune-batches --hours=720` run daily.

### 8. Scheduler guards, enforced

- **What:** every entry in `routes/console.php` gets `->onOneServer()->withoutOverlapping()`. The invitation closure gets a `->name()`, which closures need for both guards.
- **New entries:**
  - `horizon:snapshot` every five minutes, which wait estimates need;
  - the two prune commands, daily.
- **Test:** `tests/Feature/Console/ScheduleTest.php` reads `Schedule::events()` and asserts every event has `onOneServer` and a non-null mutex for overlap, naming any that doesn't.

### 9. The queues page

- **Route:** `GET /platform/queues` (`platform.queues.index`), in `routes/platform.php` behind the existing staff and two-factor middleware.
- **Authorization:** the queue routes are grouped under a new `EnsurePlatformAdministrator` middleware that answers 404 to anyone without the administrator role, so platform support gets "not found" as the spec asks. It works like `EnsurePlatformStaff` does for non-staff.
- **Actions** (`App\Actions\Platform`):
  - **`RetryFailedJob`:** `POST /platform/queues/failed/{uuid}/retry`. It pushes the stored payload back onto its own connection and queue, deletes the failed row, and records `platform.job_retried`.
  - **`ForgetFailedJob`:** `DELETE /platform/queues/failed/{uuid}`. It deletes the row and records `platform.job_forgotten`.
  - **Both:** run inside a transaction with the row locked. A missing row raises a domain exception that the controller turns into a flash message ("This failed job no longer exists."), and nothing is recorded. No password re-confirmation: neither action exposes or destroys organization data.
- **Read side:** `App\Support\Platform\QueueStatus` is an interface with a Horizon-backed implementation:
  - depth comes from `Queue::connection('redis')->size()`;
  - wait from `Laravel\Horizon\WaitTimeCalculator`;
  - "workers running" from Horizon's master supervisor repository.

  Tests bind a fake. Failed jobs are read from `failed_jobs` directly: display name and organization id from the JSON envelope, and the exception class as the text before the first `:` of the stored exception's first line. They're paginated at 25, newest first.
- **Frontend:**
  - `resources/js/pages/platform/queues/index.tsx` (thin);
  - `features/platform/components/queue-status-table.tsx`, `failed-jobs-table.tsx`, and a confirm dialog for retry and forget;
  - a "Queues" entry in the sidebar's Platform section, for administrators only.

### 10. Local development command

`php artisan dev` runs Horizon instead of `queue:listen`. Laravel 13's `dev` command takes its process list from configuration. If it can't be configured, the `composer dev` script calls `npx concurrently` with the same set.

`horizon` needs Valkey. The README tells developers to run `docker compose up -d valkey` first.

## Risks / Trade-offs

- **[Valkey not running locally → every dispatch throws]** → The README and `composer dev` say so; Horizon exits with a clear connection error. Tests don't depend on it.
- **[Horizon metrics need `horizon:snapshot`; the estimated wait is empty until the first snapshot]** → The page shows "not measured yet" rather than zero.
- **[The database cache holds scheduler locks; under heavy load it's slower than Redis]** → Acceptable for one scheduler entry. Moving cache to Redis is a later, separate change.
- **[Parsing the exception class from stored text]** → Laravel writes `Class: message in file:line`. If the text doesn't match, the page shows "Unknown" rather than the raw text, so a message can never leak.
- **[Retried payloads run again]** → Jobs must stay idempotent (OPS-06). `CheckStoredFile` is unique per file, and `SendOtpSms` may send a second SMS, which is acceptable for a passcode.
- **[Encrypting notifications changes payloads already on the database queue]** → Old unencrypted payloads still decode, because Laravel detects encryption per payload. Local queues can simply be drained.

## Migration Plan

1. **Locally:**
   1. `docker compose up -d valkey`;
   2. set `QUEUE_CONNECTION=redis` in `.env`;
   3. let `queue:listen` drain the database queue, or run `queue:work database --stop-when-empty`;
   4. start `composer dev`.
2. **Production** (first deploy with queues):
   1. provision Valkey and set the environment;
   2. run `php artisan horizon` under the process supervisor;
   3. keep one cron entry for `schedule:run`;
   4. run `horizon:terminate` on every deploy.
3. **Rollback:** set `QUEUE_CONNECTION=database` in local only. In production, rollback means redeploying the previous release; the boot guard stops a half-configured switch.

## Open Questions

- **Production worker counts:** the counts in decision 2 are starting points. Tune them against NFR-04 once real load exists.

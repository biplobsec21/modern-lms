# Proposal

## Why

Background work already exists (file checks, passcode messages, invitation and support notifications, four daily maintenance tasks), but it runs on the database queue with framework defaults: one queue for everything, no rule that a job says how often and how long it may run, failed jobs kept forever and noticed by no one, and two scheduled tasks that could run twice on two servers. The specification allows the database driver for local development only (OPS-06), and later phases add assessment scoring and bulk imports whose queues must not wait behind each other (TEN-07, NFR-04, EXM-09). This is the last foundation item of Phase 1 (sub-task 1.10).

## What Changes

- **Redis queues, supervised by Horizon.** Queues run on Redis (Valkey) in every environment except tests. Locally a Valkey container runs next to MariaDB on `127.0.0.1:6379`; tests keep the `sync` queue and need no Redis. Horizon supervises the workers and keeps the metrics, but its web dashboard is turned off.
- **After-commit dispatch by default** on every queue connection (COM-08).
- **Four named queues by priority:** `assessments`, `notifications`, `default` and `bulk`, with their own worker pools so one cannot hold up another. Every job and queued notification names its queue.
- **Job contract:** every job and queued notification declares its tries, backoff and timeout; an architecture test enforces it. Payloads that carry personal data (names, mobile numbers, email addresses, passcodes) are encrypted on the queue.
- **Failed jobs:** kept in the database for 30 days, then pruned by the scheduler. Each failure writes one structured error log entry with the job, queue, organization and exception class, and no payload. No mail or SMS is sent for now.
- **Scheduler guard:** every scheduled task runs on one server only and never overlaps itself; a test enforces it. New scheduled tasks prune failed jobs and old batches and take Horizon's metric snapshots.
- **Queues page in the platform console** (`/platform/queues`), for platform administrators only: each queue's pending jobs and estimated wait, whether the workers are running, and the failed jobs with retry and forget. Retry and forget are recorded in the platform audit history.
- **Local development:** `composer dev` runs Horizon instead of `queue:listen`; the README and `docs/architecture.md` explain the queues, the job contract and how to start Valkey.

Out of scope: health endpoints (OPS-10, Phase 7), alerts by mail or SMS, Horizon's own dashboard, moving cache and sessions to Redis, and the assessment and bulk jobs themselves (their queues exist now, empty).

## Capabilities

### New Capabilities
- `background-jobs`: how background work is queued, prioritised, retried, encrypted and recorded when it fails, and how scheduled tasks are guarded (OPS-06, OPS-07, COM-08, NFR-04).

### Modified Capabilities
- `platform-administration`: platform administrators get a queues page to watch queue health and retry or forget failed jobs, recorded in the platform audit history.

## Impact

- **Dependencies:** `laravel/horizon` (Composer); a Valkey container for local development (`compose.yaml` in the repository); the PHP `redis`, `pcntl` and `posix` extensions, which Herd's PHP 8.4 already loads.
- **Configuration:** `config/queue.php` (after-commit, Redis default, retry timing), new `config/horizon.php` (supervisors per queue, dashboard off), `.env.example`, `composer.json` `dev` script. `phpunit.xml` keeps `QUEUE_CONNECTION=sync`.
- **Code:** a `Queue` enum for the four queue names; the existing jobs (`CheckStoredFile`, `SendOtpSms`) and queued notifications (`OrganizationInvitation`, `SupportAccessRequested`) gain queue, timeout and encryption declarations; a failed-job listener; `routes/console.php` guards and new prune tasks; a queues page with its controller, Actions for retry and forget, and a platform audit action pair.
- **Tests:** architecture tests for the job contract and the scheduler guard; feature tests for after-commit dispatch, encryption, failure logging, pruning and the queues page, including denied cases for platform support and organization members.
- **Operations:** production runs `php artisan horizon` under a process supervisor and one scheduler entry; documented in the README.

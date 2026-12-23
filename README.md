# LMS

Multi-organization learning and training management platform for general education and vocational training.

- Requirements: [docs/reports/LMS final requirements specification.md](docs/reports/LMS%20final%20requirements%20specification.md)
- Delivery phases: [docs/project-delivery-phases.md](docs/project-delivery-phases.md)
- Backend architecture: [docs/architecture.md](docs/architecture.md)
- Frontend conventions: [docs/frontend-conventions.md](docs/frontend-conventions.md)

## Requirements

PHP 8.4 (with the `redis` and `pcntl` extensions), Composer 2, Node 22+, MariaDB 11.4 or MySQL 8.4, and Docker for Valkey (Redis) locally.

## Setup

```bash
cp .env.example .env
```

Set the `DB_*` values in `.env`, create the two databases (`dev_lms` for development, `test_lms` for tests), then:

```bash
composer setup
```

Copy `.env` to `.env.testing` and set `APP_ENV=testing` and `DB_DATABASE=test_lms`.

Herd's PHP accepts uploads up to 2 MB by default. Lesson images may be up to 5 MB and files in the resource library up to 25 MB, so raise "Max file upload size" in Herd's PHP settings to try larger ones locally. A queue worker must be running for an uploaded image to leave "being checked" (`herd composer dev` runs one).

## Daily commands

Background jobs need Valkey (a Redis server). Start it once; it keeps running across restarts:

```bash
docker compose up -d valkey
```

Then run the app, Horizon (the queue workers), the log viewer and Vite together:

```bash
composer dev
```

Background jobs run on four queues, highest priority first: `assessments`, `notifications`, `default` and `bulk`. Every job names its queue and declares its tries, backoff and timeout as attributes (`#[Queue]`, `#[Tries]`, `#[Backoff]`, `#[Timeout]`); an architecture test fails otherwise. Jobs that carry personal data are encrypted on the queue. See "Queues and scheduled tasks" in `docs/architecture.md`.

```bash
php artisan test
```

```bash
php artisan test --group=isolation
```

The last one is the tenant isolation suite: it proves one organization's data can never be reached from another. CI runs it as its own step, "Tenant isolation suite (release gate)", before the full test run. In the GitHub repository settings, make the `tests` workflow a required status check on the `main` branch protection rule so a failure blocks merging; the repository cannot set that itself.

To start over with a clean development database and the demo data:

```bash
herd php artisan migrate:fresh --seed
```

```bash
composer ci:check
```

## Deploying

After `php artisan migrate --force` on every deploy, bring the permission catalogue and the system role templates in line with the code (it also clears the permission cache):

```bash
php artisan lms:sync-permissions
```

Run it after any release that adds a permission, for example "Manage academic periods" (`period:manage`) or "Publish courses" (`course:publish`); until then nobody holds the new permission, so nobody can publish a course.

Uploaded files need three things in every deployed environment:

- **Storage:** `FILES_DISK=files-s3` (S3-compatible, server-side encryption `FILES_S3_ENCRYPTION`, default `AES256`; bucket `FILES_BUCKET` or `AWS_BUCKET`) or `files` on a private local path. Files are never served directly, only through signed links that expire within 5 minutes.
- **Malware scanning:** `FILE_SCANNER=clamav` with either `CLAMAV_SOCKET` or `CLAMAV_HOST`/`CLAMAV_PORT` (and `CLAMAV_TIMEOUT`). The application refuses to start in production with any other scanner. Locally, `FILE_SCANNER=local` treats only the EICAR test file as infected.
- **Upload size:** the web server and PHP (`upload_max_filesize`, `post_max_size`) must accept at least the largest limit in `lms.files.limits`, which is 25 MB for files in the resource library (5 MB for lesson images). Leave room for the rest of the form: `post_max_size` and the web server's body limit (`client_max_body_size` in nginx) should be a little above 25 MB. A larger request is answered with a clear "too large" message.
- **A queue worker and the scheduler:** new files stay "being checked" until a worker runs the check, and `lms:files:prune` (daily) removes unused uploads, rejects checks that never finished after 7 days and deletes refused records after 30 days.

Background jobs and scheduled tasks:

- **Redis:** set `QUEUE_CONNECTION=redis` and the `REDIS_*` values. The application refuses to start outside local development and tests with any other queue driver.
- **Horizon:** run `php artisan horizon` under the process supervisor (systemd, Supervisor), one per worker server. Its own dashboard is off; platform administrators see queue health and failed jobs at `/platform/queues`.
- **On every deploy:** run `php artisan horizon:terminate` so the supervisor restarts Horizon on the new code.
- **The scheduler:** exactly one cron entry, `* * * * * php artisan schedule:run`. Every scheduled task also runs on one server only and never overlaps itself.
- **Failed jobs** stay in `failed_jobs` for 30 days and write one `queue.job_failed` error log entry without personal data.

## Audit log

Every administrative and security action is recorded in an append-only, tamper-evident
audit log (see "Audit trail" in `docs/architecture.md`). Set `AUDIT_CHAIN_KEY` before the
first run:

```bash
openssl rand -base64 32
```

Check that no history was altered (exits with a failure status and names the first
broken entry otherwise):

```bash
herd php artisan lms:audit:verify
```

Remove entries older than the retention period (24 months for organizations, 12 for the
platform; never below 12):

```bash
herd php artisan lms:audit:prune
```

Both run daily from the scheduler. People holding "View audit history" read their
organization's history under Settings → Audit log; exporting needs "Export audit history".

## Organization settings

- **Profile** (Settings → Organization, needs "Update the organization"): name, optional contact email, phone (any valid number, stored in international format) and postal address, the time zone (IANA list) and the default language (English or Bangla). The status is shown read-only; only operators change it.
- **Language and time zone in use:** an organization's pages, including toasts and validation messages, are shown in its default language, and dates and times in its time zone. Account pages follow the organization shown in their navigation; the sign-in page uses the platform default. Changes apply from the next page.
- **Periods** (Settings → Periods, needs "Manage academic periods", held by owners, administrators and training managers): academic or training periods with a name, start date, end date and grade close date. The end cannot be before the start, grades cannot close before the end, names are unique within the organization (ignoring case and spaces), and periods may overlap.
- **Logo** (Settings → Organization, needs "Update the organization"): a PNG, JPEG or WebP up to 2 MB. A new logo is checked in the background first (type, size, malware scan, image re-saved without its metadata) and replaces the old one only when it passes; until then the page shows it as being checked and the previous logo stays. Refused uploads are shown for 24 hours. The logo appears in the sidebar and the organization switcher for the organization's members.
- Every profile, logo and period change is recorded in the audit log.
- **Resources** (Resources in the navigation, needs "View the resource library"): the organization's library of teaching material. A resource is an uploaded file (PDF, Word, Excel, PowerPoint, text, CSV or an image, up to 25 MB), a web link, or a catalog reference to a book by its ISBN or catalog number. Teachers add resources and change their own; training managers, administrators and owners change any. Superseding a resource adds a new version and keeps the earlier ones. A file is checked before anyone can download it, and an office document with macros is refused. Uploading a file gives no right to share it, so a file needs a rights note.

## Members and invitations

- Owners and admins invite someone who already has an account by their **mobile number**, with a role, under Settings → Organization. The person gets an SMS (and an email if their account has one) and sees the invitation on their dashboard; they accept or decline it there. An invitation works only for the account it was sent to, and expires after 3 days.
- Pending invitations can be **resent** (a new link; the old one stops working; at most once a minute) or **revoked**.
- Adding a user whose mobile number already has an account offers "Invite to this organization instead".
- Members can be **suspended**, with an optional reason, and **reinstated**. A suspended member cannot open the organization but keeps their roles; their other organizations are unaffected. An organization always keeps at least one active owner.
- Upgrade note: invitations used to be addressed by email. The migration `2026_12_03_000400_bind_invitations_to_invitees` links each pending invitation to the account with that email and **deletes invitations whose email matches no account**, printing how many it deleted. Invite those people again once they have an account.

## Demo accounts (local only)

Sign-in is by mobile number and password. With `DEMO_MODE=true` in `.env`, `herd php artisan db:seed` creates the organization "Demo Training Center" (`/demo-training-center/`) with one user per user type, and a second organization "Demo Skills Institute" (`/demo-skills-institute/`). Each demo organization also gets two periods, "2027 Intake 1" (January to June 2027) and "2027 Intake 2" (July to December 2027). Running it again resets their names, roles, password and the sample periods' dates.

| User type                  | Mobile      | Role (template)      | Can do today                                                             |
| -------------------------- | ----------- | -------------------- | ------------------------------------------------------------------------ |
| Platform administrator     | 01300000001 | Platform admin       | The platform console at `/platform`; not a member of either organization |
| Organization owner         | 01300000002 | Owner                | Everything, including custom roles and the owner role                    |
| Organization administrator | 01300000003 | Administrator        | Users, members, invitations, role grants, audit log                      |
| Training manager           | 01300000004 | Training manager     | View users and the permission matrix, manage periods                     |
| Teacher                    | 01300000005 | Teacher              | Dashboard and own account (teaching permissions come later)              |
| Assessor                   | 01300000006 | Assistant / assessor | Dashboard and own account                                                |
| Learner                    | 01300000007 | Learner              | Dashboard and own account                                                |
| Guardian                   | 01300000008 | Guardian             | Dashboard and own account                                                |

- The training manager (`01300000004`) is also a teacher in Demo Skills Institute. Sign in as them to try the organization switcher and to see that each organization shows only its own users.
- Every organization page lives under its address, for example `/demo-training-center/dashboard` and `/demo-training-center/users`. Someone who is not a member of an organization gets "not found" there.
- The platform administrator (`01300000001`) is asked to set up two-factor authentication at first sign-in, then lands on `/platform`: the organization list, status changes and support access requests. To look inside a demo organization they request support access there; the owner (`01300000002`) approves it under Settings → Support access.
- Password for all of them: `DEMO_USER_PASSWORD` in `.env`.
- One-time passcode: `DEMO_OTP` in `.env` is accepted wherever a passcode is asked for. The real passcode also works; with `SMS_DRIVER=log` it is written to `storage/logs/laravel.log` once the queue worker has run (`herd composer dev` runs one).
- The list of personas and the template each holds is in `config/demo.php`. The owner can try custom roles under Settings → Roles, for example an "Auditor" role with "View audit history" granted to the teacher.
- The application refuses to boot in production if any `DEMO_*` value is set.
- There is no public sign-up. Create the first owner of a real organization with `herd php artisan lms:create-admin "Name" 017XXXXXXXX --organization="Organization name"`; owners and admins add other users from the Users page. People cannot create or delete organizations themselves.
- Platform staff are given their role from the console: `herd php artisan lms:platform-staff 017XXXXXXXX administrator` (or `support`), and `herd php artisan lms:platform-staff 017XXXXXXXX --revoke` to take it away. The account must already exist. Platform administrators can then create organizations from `/platform/organizations`. In production, platform staff should not also be members of an organization.

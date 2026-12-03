# LMS — project guide

Multi-organization learning management platform. Requirements: `docs/reports/LMS final requirements specification.md`. Build order: `docs/project-delivery-phases.md`.

## Stack

Laravel 13, PHP 8.4, Inertia 3 + React 19 + TypeScript, Tailwind 4, shadcn/ui, Pest 5, Larastan, Pint. Started from the official React starter kit (Teams variant, Fortify auth, Wayfinder routes).

## Local environment

- Served by Herd at `http://lms.test`; the site is isolated to PHP 8.4.
- The default `php` on PATH is 8.2. Use `herd php` / `herd composer` or `~/Library/Application Support/Herd/bin/php84` for every PHP command.
- Database is MariaDB 11.4 in Docker (`backend-mariadb-1`, 127.0.0.1:3306). Development database `dev_lms`, test database `test_lms` (`.env.testing` and `phpunit.xml`). The spec names MySQL 8.4 LTS; keep SQL portable between the two.
- Queues run on Valkey (Redis) in Docker (`lms-valkey-1`, 127.0.0.1:6379, from `compose.yaml`): `docker compose up -d valkey`. `composer dev` runs Horizon. Tests use the `sync`/`database` drivers and need no Valkey.
- Database shell: `docker exec -i backend-mariadb-1 mariadb -uroot -p<password> dev_lms`.

## Demo accounts

- `DEMO_MODE=true` in `.env` plus `herd php artisan db:seed` (or `migrate:fresh --seed`) gives one user per user type in `/demo-training-center/`: mobiles `01300000001` (platform administrator: platform role, no membership, needs two-factor) to `01300000008` (guardian), listed in `README.md` and `config/demo.php`. The training manager `01300000004` also belongs to `/demo-skills-institute/`, for checking switching and isolation.
- Password is `DEMO_USER_PASSWORD`, the passcode accepted everywhere is `DEMO_OTP` (both in `.env`). Never put demo values in `.env.testing`; tests turn demo mode on with `config()`.
- First owner of a real organization: `herd php artisan lms:create-admin`, or a platform administrator at `/platform/organizations`. Platform roles: `herd php artisan lms:platform-staff`. Users cannot create organizations.

## Commands

- `herd composer dev` — run the app, queue and Vite together
- `herd php artisan test` — test suite (uses `test_lms`)
- `herd php artisan test --group=isolation` — tenant isolation suite (a CI release gate)
- `herd composer ci:check` — everything CI runs
- `npm run check` / `npm run types:check` / `npm run build`

## Rules

- Follow `docs/architecture.md` (backend layering) and `docs/frontend-conventions.md`.
- Business rules live in Actions and Domain classes, never in controllers.
- Every feature references its requirement IDs from the spec and ships with tests, including authorization-denied cases.
- Never trust tenant IDs, roles or ownership sent by the browser.
- Organization pages go in `routes/organization.php` under `/{organization}/`; organization-owned models use `BelongsToOrganization`; URLs and props use `public_id`/`slug`, never numeric ids. See "Organizations and tenant isolation" in `docs/architecture.md`.

## Working rules (set by the owner)

- **Run only relevant tests.** After a task, run the tests for the files and area that task touched (for example `herd php artisan test tests/Feature/Auth` or `--filter`), plus lint and static analysis on changed files. Do not run the full suite after every task; the full suite runs in CI.
- **Use subagents for independent work.** When two or more tasks do not depend on each other and do not touch the same files, run them in parallel subagents. Only one agent at a time may run tests against `test_lms`.
- **No public signup.** There is no self-registration in the frontend for now. An administrator creates users and assigns their roles.
- **Login is mobile number + password.** Email is optional.
- **UI follows `docs/design/reference-dashboard.webp`:** compact density, matching font.
- **Component-based views:** thin pages, domain code in `resources/js/features/<domain>/`, every form field through `components/form/field.tsx`. The structure and rules are in `docs/frontend-conventions.md` ("Component architecture").

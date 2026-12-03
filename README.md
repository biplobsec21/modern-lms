# LMS

Multi-organization learning and training management platform for general education and vocational training.

- Requirements: [docs/reports/LMS final requirements specification.md](docs/reports/LMS%20final%20requirements%20specification.md)
- Delivery phases: [docs/project-delivery-phases.md](docs/project-delivery-phases.md)
- Backend architecture: [docs/architecture.md](docs/architecture.md)
- Frontend conventions: [docs/frontend-conventions.md](docs/frontend-conventions.md)

## Requirements

PHP 8.4, Composer 2, Node 22+, MariaDB 11.4 or MySQL 8.4.

## Setup

```bash
cp .env.example .env
```

Set the `DB_*` values in `.env`, create the two databases (`dev_lms` for development, `test_lms` for tests), then:

```bash
composer setup
```

Copy `.env` to `.env.testing` and set `APP_ENV=testing` and `DB_DATABASE=test_lms`.

## Daily commands

```bash
composer dev
```

```bash
php artisan test
```

```bash
composer ci:check
```

## Demo accounts (local only)

Sign-in is by mobile number and password. With `DEMO_MODE=true` in `.env`, `herd php artisan db:seed` creates the organization "Demo Training Center" and one user per user type. Running it again resets their names, roles and password.

| User type                  | Mobile      | Team role for now |
| -------------------------- | ----------- | ----------------- |
| Platform administrator     | 01300000001 | admin             |
| Organization owner         | 01300000002 | owner             |
| Organization administrator | 01300000003 | admin             |
| Training manager           | 01300000004 | admin             |
| Teacher                    | 01300000005 | member            |
| Assessor                   | 01300000006 | member            |
| Learner                    | 01300000007 | member            |
| Guardian                   | 01300000008 | member            |

- Password for all of them: `DEMO_USER_PASSWORD` in `.env`.
- One-time passcode: `DEMO_OTP` in `.env` is accepted wherever a passcode is asked for. The real passcode also works; with `SMS_DRIVER=log` it is written to `storage/logs/laravel.log` once the queue worker has run (`herd composer dev` runs one).
- The list of personas and their role mapping is in `config/demo.php`.
- The application refuses to boot in production if any `DEMO_*` value is set.
- There is no public sign-up. Create the first owner of a real organization with `herd php artisan lms:create-admin "Name" 017XXXXXXXX --team="Organization name"`; owners and admins add other users from the Users page.

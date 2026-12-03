# Tasks

## 1. Mobile number foundation

- [x] 1.1 Add the phone-number library and `APP_PHONE_REGION` config; verify `composer install` succeeds on PHP 8.4 and the library reports Laravel 13 support
- [x] 1.2 Create the mobile-number value object in `app/Domain` (parse local/international input to E.164, equality, validity); verify with unit tests covering `017…`, `+88017…`, spaces/dashes and invalid input
- [x] 1.3 Add a migration: `users.mobile` (unique, required), `users.mobile_verified_at`, `users.email` nullable; verify `migrate:fresh` passes on `dev_lms` and `test_lms`
- [x] 1.4 Update the `User` model, `UserFactory` (mobile always, email optional, `unverified()` state for mobile) and a reusable mobile validation rule; verify by running the kit's `tests/Feature/Auth` folder

## 2. One-time passcodes

- [x] 2.1 Add `config/otp.php` (length, expiry, attempts, resend wait, request limits) and the OTP challenges table storing a hash of the code; verify the migration runs
- [x] 2.2 Add the `SmsSender` contract with `log` and `null` drivers selected by `SMS_DRIVER`, queued after commit; verify a test asserts the log driver writes the message and the null driver sends nothing
- [x] 2.3 Implement issue and verify Actions with domain rules for expiry, single use, purpose binding, attempt limit and resend wait; verify feature tests for every scenario in `specs/otp-verification/spec.md`
- [x] 2.4 Add per-mobile and per-address rate limiters for passcode requests; verify a test that exceeds the limit is refused
- [x] 2.5 Verify by test that passcodes never appear in logs or exception context outside the log driver

## 3. Mobile authentication (backend)

- [x] 3.1 Switch Fortify's username to `mobile` with normalizing authentication and the login rate limiter keyed by mobile and address; verify with the login feature tests (local-form login, generic failure message, lockout, email not accepted)
- [x] 3.2 Remove the registration and email-verification features and the `verified` middleware from app routes; verify tests that the register routes return not found and delete the kit's registration and email-verification tests
- [x] 3.3 Add `must_change_password` to users and the middleware and endpoint for the first-sign-in password change; verify tests for the forced redirect and for rejecting the temporary password as the new one
- [x] 3.4 Implement password reset by OTP (request, verify, set password) with identical responses for unknown numbers; verify tests for success, reuse, unknown number and expired code
- [x] 3.5 Implement change of mobile number with password confirmation and verification of the new number; verify tests that the number changes only after verification
- [x] 3.6 Update the remaining kit auth and settings tests from email to mobile and confirm two-factor and passkey flows still pass; verify by running `tests/Feature/Auth` and `tests/Feature/Settings` only

## 4. User administration

- [x] 4.1 Implement the `CreateUser` Action with policy (owner/admin only, own organization only), domain rules for assignable roles, and membership attachment in one transaction; verify Action and policy tests for every scenario in `specs/user-administration/spec.md`
- [x] 4.2 Implement role change, temporary-password reset (ending the user's sessions) and pre-first-sign-in mobile correction Actions; verify tests for escalation refused, own role refused and sessions ended
- [x] 4.3 Add controllers, Form Requests and routes for the user list, create and edit pages; verify HTTP tests including a cross-organization request being refused
- [x] 4.4 Add the `lms:create-admin` artisan command; verify a test that it creates an owner with `must_change_password` set

## 5. Frontend

- [x] 5.1 Update the login and profile pages to the mobile field (`type="tel"`, `inputmode`, `autocomplete="tel"`) with email optional, and remove the register page and every sign-up link; verify `npm run types:check` and `npm run check` pass
- [x] 5.2 Build the passcode entry page (single labelled input, `autocomplete="one-time-code"`, resend with visible countdown, clear errors), the forgot/reset password pages and the first-sign-in set-password page; verify keyboard-only use and announced errors in a browser
- [x] 5.3 Build the admin user list, create-user and edit-role pages, showing the temporary password once (the administrator reads or copies it in the form before saving; the server never returns it afterwards); verify in a browser that a non-admin cannot reach them
- [x] 5.4 Add English and Bengali strings for all new text in `lang/en.json` and `lang/bn.json`; verify no hard-coded strings remain in the new pages
- [x] 5.5 Verify in a browser at `http://lms.test`: admin creates a user, that user signs in, is forced to set a password, signs out, and resets the password by OTP

## 6. Demo mode

- [x] 6.1 Add `config/demo.php` (switch, shared password, demo passcode, persona list with fixed mobile numbers and role mapping) and the `DEMO_*`, `SMS_DRIVER`, `APP_PHONE_REGION` entries in `.env`, `.env.example` (empty values) and `.env.testing`; verify `config('demo')` reads them
- [x] 6.2 Add the production boot guard and the verifier's production check; verify tests that booting with demo settings in production fails and the demo passcode is rejected in production
- [x] 6.3 Accept the demo passcode in non-production when demo mode is on, and never send messages for demo numbers; verify tests for both
- [x] 6.4 Add an idempotent `DemoUserSeeder` creating the demo organization and one user per persona (password already set, no forced change), wired into `DatabaseSeeder` when demo mode is on; verify running `db:seed` twice leaves one row per persona
- [x] 6.5 Document the demo accounts (mobile number per user type, where the password and passcode are set) in `README.md` and update `CLAUDE.md`; verify signing in as two different personas works in a browser

## 7. Integration check

- [x] 7.1 Run lint, static analysis, architecture tests, frontend checks and build with PHP 8.4, plus only the test folders this change touched (`tests/Feature/Auth`, `tests/Feature/Settings`, the new OTP, user-administration and demo tests); verify all pass (the full suite runs in CI)
- [x] 7.2 Run `openspec validate mobile-login-demo-users --strict` and resolve any findings

## Workflow follow-up

- Annotate `ACC-01`, `ACC-03` and `REG-02` in the requirements specification as mobile-first when this change is archived.
- Archive the change after review.

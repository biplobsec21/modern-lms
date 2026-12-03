# Design

## Context

The app is the Laravel 13 React starter kit (Teams variant) with Fortify. Fortify is configured with `username => email`; the `users` table has `email` unique and required; registration, email verification, password reset, TOTP two-factor and passkeys are enabled. Only three team roles exist (`owner`, `admin`, `member`); the nine user types in the requirements specification arrive in Phase 1. The local database is MariaDB 11.4 (`dev_lms`, tests on `test_lms`). Backend layering rules in `docs/architecture.md` apply. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- One canonical stored form for mobile numbers so uniqueness and lookup are reliable.
- OTP handling that is safe by default and testable without sending SMS.
- Demo credentials that are convenient locally and impossible to enable in production by accident.

**Non-Goals:**
- Choosing or integrating a production SMS provider (only the interface and a `log` driver).
- Mobile-based team invitations, SSO, or changing TOTP two-factor and passkeys.
- OTP as a login second factor (TOTP and passkeys already cover that).

## Decisions

1. **Store mobile numbers in E.164, accept local input.** Input such as `017XXXXXXXX` is parsed with a default region and stored as `+88017XXXXXXXX`. The default region comes from config (`APP_PHONE_REGION`, default `BD`). A value object in `app/Domain` owns parsing and equality. *Alternative:* store raw input — rejected, the same number could register twice in different formats. Library: `propaganistas/laravel-phone` (libphonenumber); confirm Laravel 13 support at implementation and fall back to `giggsey/libphonenumber-for-php-lite` directly if needed.
2. **Keep Fortify, switch the username field to `mobile`.** Login keeps Fortify's pipeline (rate limiting, two-factor challenge, passkeys) with a custom `authenticateUsing` that normalizes the number first. *Alternative:* replace Fortify with hand-written auth — rejected, it would discard the kit's 2FA and passkey work.
3. **No public registration; administrators create users.** `Features::registration()` and `Features::emailVerification()` are removed, so the register routes do not exist (not merely hidden). A `CreateUser` Action, callable by organization owners and admins, creates the account with name, mobile, role and a temporary password and attaches the membership in one transaction. The account is flagged `must_change_password`; a middleware sends such users to a set-password page until they choose their own. `email` becomes nullable and stays unique when present. `mobile_verified_at` is set the first time the user completes any OTP step. *Alternative:* send an OTP invitation so the admin never knows a password — better security, but it needs a real SMS provider on day one; revisit when a provider is chosen.
3a. **Role assignment uses the kit's membership roles for now.** Admins choose from the roles that exist (`owner` is not assignable); an admin cannot grant a role above their own or change their own role. Phase 1 replaces the role list without changing the flow. The very first administrator comes from the demo seeder locally and from an artisan command (`lms:create-admin`) elsewhere.
4. **Password reset by OTP is a custom flow, not the password broker.** The broker is keyed by email. The new flow is: request (mobile) → OTP challenge → new password. Responses never reveal whether a number is registered.
5. **One OTP service for all purposes.** A challenge row stores user or mobile, purpose (`reset_password`, `change_mobile`), a hash of the code, expiry, attempt count and consumed time. Codes are 6 digits, valid 5 minutes, 5 attempts per challenge, one active challenge per mobile and purpose, resend allowed after 60 seconds. These numbers are defaults in config, not requirements of the storage design. Codes are never logged except by the `log` SMS driver in non-production.
6. **SMS behind an interface.** `SmsSender` contract with `log` and `null` drivers now; a real provider is a later adapter. Sending is queued after commit.
7. **Demo mode is one switch with a fail-closed guard.** `DEMO_MODE=true` enables the fixed `DEMO_OTP` and the demo seeder. A boot-time check throws when `APP_ENV=production` and any `DEMO_*` value is set, and the OTP verifier independently ignores the demo code in production. *Alternative:* allow a demo OTP per environment flag only — rejected, a single leaked env line would become a back door.
8. **Demo users are defined once in config, one per user type.** `config/demo.php` lists the personas from the requirements specification that need an account: platform administrator, organization owner, organization administrator, training manager, teacher, assessor, learner, guardian. Each has a fixed demo mobile number and is mapped to the nearest existing team role (`owner`, `admin`, `member`) until Phase 1 roles exist; the mapping lives in that one file so Phase 1 only edits it. All share `DEMO_USER_PASSWORD`. The public verifier needs no account. Demo numbers use a clearly reserved block and, outside production, are never passed to a real SMS driver. In production no number is treated as a demo number, because the block is a live operator range.
9. **`.env` holds secrets and switches only.** `DEMO_MODE`, `DEMO_USER_PASSWORD`, `DEMO_OTP`, `SMS_DRIVER`, `APP_PHONE_REGION`. Per-user mobile numbers live in `config/demo.php` and are documented in the README, not repeated as nine env pairs.

## Risks / Trade-offs

- [Demo OTP reaches production] → boot guard plus verifier check plus a test for both.
- [SMS pumping / OTP abuse once a real provider is attached] → per-mobile and per-IP rate limits and resend cooldown are in scope now.
- [Existing tests and factories assume email] → update the factory first; treat the existing auth test suite as the regression net.
- [Users lose access when they change SIM] → an administrator can set a new temporary password and correct the mobile number from the user admin page.
- [Administrator knows the temporary password] → forced change at first sign-in; the temporary password is shown once and never stored in readable form or logged.
- [Administrator mistypes a mobile number] → duplicate and format checks at creation; the number is editable by an administrator until the user first signs in.
- [Passkeys and password-confirmation screens reference email] → audit those screens during the frontend task.
- [The phone library may lag Laravel 13] → fallback named in decision 1.

## Migration Plan

Development only so far: one migration adds the columns and makes `email` nullable; `migrate:fresh --seed` on `dev_lms`. No production data exists, so no backfill is needed. Rollback is the migration's `down()`.

## Open Questions

- Which SMS provider to use in production, and its sender ID rules.
- Whether email, when present, should later be verified and usable as a second recovery channel.

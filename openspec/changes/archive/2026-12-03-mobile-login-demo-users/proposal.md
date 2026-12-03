# Proposal

## Why

Most target learners and trainers have a mobile phone but no reliable email address, while the starter kit only supports email + password login with email-based verification and reset. Local development and demos also need ready-made accounts for every user type without a real SMS provider.

## What Changes

- **BREAKING** Login identifier changes from email to mobile number + password. Mobile number becomes required and unique; email becomes optional.
- **BREAKING** Public self-registration is removed from the frontend for now. An administrator creates each user (name, mobile number, role, temporary password) and assigns their role; the user must set their own password at first sign-in.
- Password reset moves from an emailed link to an OTP sent to the mobile number.
- Email verification is no longer required to use the app; an email address, when given, is only a contact detail.
- One-time passcodes are used for password reset and for changing a mobile number.
- A one-time-passcode service issues, delivers, verifies and rate-limits codes, with a pluggable SMS channel and a `log` channel for development.
- Demo mode for local and test environments: a fixed demo OTP and a seeded demo organization with one account per user type, all driven by `.env` values.
- The application refuses to start in production when demo mode values are present.
- Out of scope: public self-registration, inviting members by mobile number, a real SMS provider integration, per-organization login policy, and the Phase 1 role model (demo accounts map to the roles that exist today).

## Capabilities

### New Capabilities
- `mobile-auth`: signing in and recovering an account with a mobile number and password, with email optional and no public registration.
- `otp-verification`: issuing, delivering, verifying and limiting one-time passcodes for password reset and mobile number change.
- `user-administration`: administrators creating user accounts in their organization and assigning and changing roles.
- `demo-accounts`: demo mode for non-production environments — fixed demo OTP, seeded demo users per user type, and the production safety guard.

### Modified Capabilities

None. No capability specs exist yet.

## Impact

- **Database:** `users` gains `mobile` (unique, required) and `mobile_verified_at`; `email` becomes nullable; a new table stores hashed OTP challenges. `password_reset_tokens` is no longer used for resets.
- **Auth:** Fortify username field, login and reset actions and views, rate limiters; the registration and email-verification features are switched off and the `verified` middleware is removed from app routes.
- **User administration:** new admin pages and Actions for creating users and assigning roles within the organization (built on the kit's team membership until Phase 1 roles exist).
- **Frontend:** login, forgot/reset password and profile pages; register page and its links removed; new OTP entry page, first-sign-in password page and admin user pages; translation strings (English and Bengali).
- **Config and env:** new `DEMO_*`, `OTP_*` and `SMS_DRIVER` settings in `.env`, `.env.example` and `.env.testing`.
- **Seeders, factories and tests:** `UserFactory`, `DatabaseSeeder`, and every existing auth/settings test that logs in or registers by email.
- **Dependencies:** a phone-number parsing library (libphonenumber-based).
- **Requirements baseline:** changes the email-first assumptions of `ACC-01`, `ACC-03` and `REG-02` in `docs/reports/LMS final requirements specification.md`; the spec document should be annotated when this change is archived.

# Tasks

Each group leaves the application releasable and ships its own tests, en and bn strings and documentation. Run only the tests for the area touched.

## 1. Close the defects

- [x] 1.1 Add the sole-account rule (ACC-03) to temporary password reset and mobile correction, send the holder a message on reset, and hide the controls when refused; verify with feature tests for shared, invited-elsewhere, platform-staff and own-only targets
- [x] 1.2 End other sessions and rotate the remember token on password and mobile change (ACC-11); verify with a test that a second session is refused afterwards
- [x] 1.3 Remove immediate self-deletion (`DeleteAccount`, its route and button) and show a "contact support" notice until group 6; verify a delete request from a last owner changes nothing

## 2. Second factor (ACC-02, ACC-12, SEC-03, SSO-07)

- [ ] 2.1 Pin `laravel/passkeys`, add the passkey adapter and the architecture test limiting its imports; verify the arch test and existing passkey tests pass
- [ ] 2.2 Add `Permission::requiresSecondFactor()` and `SecondFactorPolicy` with the organization extra-role table and its audit entry; verify with a generated template-by-permission test and custom-role and marked-role cases
- [ ] 2.3 Record session assurance on code, passkey and enrolment events; verify each sets it, and a remember-cookie sign-in does not
- [ ] 2.4 Enforce in `ResolveOrganization`, the console, the support view and account-page shared props, replacing `hasConfirmedTwoFactor`; add factory states and the `actingAs` helper; verify redirect, step-up, switching and write-request scenarios, and the isolation suite
- [ ] 2.5 Build the step-up page (code, passkey, recovery code) with throttling; verify with feature tests and a browser check
- [ ] 2.6 Require assurance for factor, recovery-code, password and mobile changes; verify a password-only session cannot add a factor
- [ ] 2.7 Move recovery codes to the hashed table with the data migration, issue them for passkey enrolment, show once; verify used, replaced and migrated codes
- [ ] 2.8 Send the factor added, removed and reset notices and end other sessions on factor change; verify one message per event and the session test
- [ ] 2.9 Add the roles setting on the organization settings page and the `lms:mfa:reset` command; verify permission refusals and that owner and administrator cannot be unmarked
- [ ] 2.10 Seed demo factors and accept the demo passcode for demo numbers only; verify the demo scenarios and the production guard, and update README, `config/demo.php` and `docs/architecture.md`

## 3. Sessions and activity (ACC-08, ACC-11)

- [ ] 3.1 Add session list, revoke one and revoke others to the security page; verify list, revoke and foreign-session "not found" tests
- [ ] 3.2 Add the recent activity list from the platform history with a fixed action set and 90-day window; verify it shows own entries only and no organization actions

## 4. Mobile verification (ACC-01, ACC-03)

- [ ] 4.1 Add the `verify-mobile` passcode purpose, gate middleware and page before the password change; verify new, existing-unverified and skip-attempt scenarios and that factories and demo users are verified
- [ ] 4.2 Allow number correction while unverified instead of before first sign-in; verify a signed-in unverified user can be corrected and a verified one cannot
- [ ] 4.3 Require a passcode before a temporary password from an organization administrator is replaced (`users.password_needs_passcode`, proof kept in the session); verify that an account invited elsewhere after a reset cannot be joined with the temporary password alone, that the mark clears with the new password, and that a password without the mark asks for no passcode

## 5. Account administration (ACC-07)

- [ ] 5.1 Add suspension columns and the suspend and reactivate Actions, enforced on password, passkey, reset and live sessions; verify every account-suspension scenario
- [ ] 5.2 Add the console account directory (exact number lookup, audited) with a policy; verify support staff and owners are refused and no organization data is in the page props
- [ ] 5.3 Add console actions for suspend, factor reset and temporary password with reason and recent password; verify refusals on own account and the audit entries

## 6. Data download and deletion (ACC-09)

- [ ] 6.1 Add the account data download as a named cross-organization read; verify content for a two-organization user and that no secret or other person appears
- [ ] 6.2 Add deletion requests (request, cancel, status) replacing the notice from 1.3; verify one open request per account
- [ ] 6.3 Make `users.mobile` nullable, add `AnonymizeAccount` and fix code assuming a number or a name source; verify the anonymization scenarios and `lms:audit:verify` passes
- [ ] 6.4 Add console review with last-owner and platform-role refusals and the holder's notice; verify approve, refuse and refused-approval tests; note in `docs/project-delivery-phases.md` what 7.1 still owes

## 7. Personal preferences (ACC-01, ACC-06)

- [ ] 7.1 Add display name, language and time zone, and put them first in `SetLocale` and the date formatting hook; verify precedence tests including calendar dates not shifting
- [ ] 7.2 Add notification preferences with essential notices locked and apply them to invitation email; verify the preference scenarios

## 8. Member profiles (ACC-10, ACC-14, ACC-15)

- [ ] 8.1 Add the profile and identifier tables, the four permissions, policies and the organization member settings; verify permission matrix, schema isolation and settings tests
- [ ] 8.2 Add the profile page with date of birth or band and derived minor status; verify boundary-birthday, undecidable-band and unknown cases
- [ ] 8.3 Add encrypted identifiers with validation, masked display and audited reveal; verify ciphertext in the database, values absent from props without permission and from audit entries, and `IDENTIFIER_KEY` in `.env.example` and README
- [ ] 8.4 Add profile photos through the files foundation; verify switched-off, quarantined and cross-organization cases
- [ ] 8.5 Add learner numbers and `/{organization}/sign-in` with throttling and audit; verify the sign-in scenarios, no organization enumeration and the isolation sweep
- [ ] 8.6 Annotate ACC-10 in the requirements specification (mobile stays required, learner number is a second identifier); verify the note names this change

## 9. View as (ACC-13)

- [ ] 9.1 Add the permission, visit table and start and end Actions; verify every allowed and refused target
- [ ] 9.2 Apply the visit in `ResolveOrganization` with read-only enforcement, expiry, `impersonator_id` and page entries; verify refusal, export, expiry, revoked-permission and audit tests
- [ ] 9.3 Confine shared props and addresses to the organization and show the banner; verify with a two-organization target that no other organization, invitation or account page is reachable, and check the banner in the browser

## 10. Integration

- [ ] 10.1 Run `herd composer ci:check` and the isolation group; verify both pass
- [ ] 10.2 Walk through in a browser with demo accounts: first sign-in verification, factor setup, step-up on switching, session revoke, learner sign-in, view as; record anything not verifiable locally

## Workflow follow-up

- Choose and connect an SMS provider before onboarding real users.
- Raise separate changes for password rules (`SEC-02`) and role-based session timeouts (`SEC-05`).
- Archive the change and annotate the delivery phases once merged.

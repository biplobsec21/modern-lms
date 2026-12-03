# Tasks

## 1. Invitations addressed to an account

- [x] 1.1 Add the invitations migration from design decision 1:
  - columns `invitee_id` (foreign key to `users`, cascade, indexed with `organization_id`), `mobile` and `last_sent_at`;
  - move existing rows by `LOWER(email)`, delete the unmatched ones and report the count;
  - drop `email`;
  - a reversible `down()`.

  Update `Invitation` (fillable, casts, `invitee()` relation, `getRouteKeyName()` returning `public_id`) and `InvitationFactory`. Verify with `tests/Migrations/MoveInvitationsToInviteesTest.php`: roll back, seed email invitations (one matching an account, one not), migrate, assert the mapping and the deletion, roll back and assert `email` is restored. Run `migrate:fresh` on `dev_lms` and `test_lms`.
- [x] 1.2 Rework creating an invitation (design decision 2):
  - `CreateInvitationRequest` parses the mobile with `MobileNumber::parse`, resolves the account, and answers the spec's field errors (no account, already a member, suspended member, invitation pending);
  - `CreateInvitation::handle($actor, $organization, User $invitee, Role $role)` locks the invitee row, re-checks inside the transaction, checks the grant, stores `mobile` and `last_sent_at`, and audits `{mobile, role}`;
  - replace `UniqueInvitation` accordingly.

  Verify with `tests/Feature/Organizations/InvitationTest.php`:
  - every "Inviting an existing account by mobile number" scenario, including several number formats and the authorization-denied and role-limit cases;
  - a concurrent second invitation for the same account refused.
- [x] 1.3 Bind accepting and declining to the invitee:
  - `InvitationCodes::pendingFor()` and `ValidInvitation` match on `invitee_id`;
  - the refusal message does not reveal the invitee;
  - `AcceptInvitation` and `DeclineInvitation` work unchanged apart from that.

  Verify with tests:
  - another signed-in account presenting the code is refused and the invitation stays pending;
  - the invitee can still accept after a mobile correction;
  - accepting leaves the first organization's membership intact;
  - "staff in A, learner in B" ends with one account holding both roles;
  - an expired invitation is refused.
- [x] 1.4 Deliver the notice (design decision 3):
  - add `App\Notifications\Channels\SmsChannel` using `SmsSender`;
  - `OrganizationInvitation` goes to the invitee by SMS, plus mail only when the account has an email, with a message naming the inviter and organization and linking to the login page.

  Verify with `Notification::fake()` tests: SMS only for a mobile-only account; SMS and mail for an account with email; nothing sent when the surrounding transaction rolls back. Also check the SMS text contains no role permissions.
- [x] 1.5 Keep codes out of organization pages (design decision 4):
  - the settings page props expose `publicId`, `mobile`, `role` and `expiresAt`, but no `code`;
  - cancel binds `{invitation}` by `public_id`;
  - the isolation sweep fixture for `invitation` uses `public_id`.

  Verify with a test asserting no invitation code appears in the settings page props or in any organization route URL, and with `herd php artisan test --group=isolation`.

## 2. Resend and limits

- [x] 2.1 Add `ResendInvitation`, `InvitationResentTooSoon`, `AuditAction::InvitationResent` (`invitation.resent`, group Invitations, label in en and bn), and the route `POST settings/organization/invitations/{invitation}/resend` authorized by `inviteMember` (design decision 5). Verify with tests for:
  - a new code and expiry, with the old link refused;
  - an expired invitation becoming pending again;
  - a second resend within a minute refused, with nothing sent;
  - no permission refused;
  - an accepted invitation refused;
  - another organization's invitation answering 404 under both addresses;
  - the audit entry holding the public id and mobile but no code.
- [x] 2.2 Add the `invitations` rate limiter (10 per minute per user) on the create and resend routes (design decision 7). Verify with a test that the eleventh request in a minute answers 429 and sends nothing.

## 3. Suspension and reinstatement

- [x] 3.1 Make `MemberRoles::lockOwners()` count only owners with an active membership, and add `Guard::assertCanManageMembership()`, which compares against the permissions of held roles whatever the membership status (design decision 6). Verify with the existing Access, RoleActions and OrganizationMember tests, and with new cases:
  - revoking one's own owner role is refused when the only other owner is suspended;
  - an administrator cannot manage a suspended owner.
- [x] 3.2 Add `SuspendMember` and `ReinstateMember`, with `AuditAction::MemberSuspended` and `MemberReinstated` (security events, Membership group, labels in en and bn), the `suspendMember` policy ability, and the routes `POST` and `DELETE settings/organization/members/{user}/suspension`. Verify with `tests/Feature/Organizations/MemberSuspensionTest.php`, covering every new "Membership status" scenario and the access-control owner scenarios:
  - the suspended teacher's next request answers 404;
  - roles are kept;
  - reinstating restores access without a new grant;
  - self-suspension is refused;
  - suspending an owner as an administrator is refused;
  - suspending the last active owner is refused with "needs an owner";
  - no permission is refused;
  - another organization's member answers 404;
  - a repeated suspend records nothing;
  - the audit entry holds the status change and the reason.

  Add the new routes to the isolation sweep, and check that its "changes nothing in organization A" snapshot covers `memberships.status`.

## 4. Switching and adding existing accounts

- [x] 4.1 Rotate the session in `ResolveOrganization` when the session holds a different organization (design decision 8). Verify with tests:
  - switching from A to B changes the session id and keeps the user signed in and the CSRF token;
  - a second page in the same organization keeps the id.
- [x] 4.2 When `UserController::store` catches `MobileNumberTaken` and the actor may invite, flash `existingAccount` with the normalized number (design decision 9). Verify with `CreateUserHttpTest`:
  - the flash is present for an administrator holding "create invitations" and absent without it;
  - posting the offered invitation creates a pending invitation for the existing account and no new user.

## 5. Screens

- [x] 5.1 Update the organizations feature (design decision 10):
  - the invite modal takes a mobile field through `components/form/field.tsx`;
  - invitation rows show mobile, role and expiry, with resend and revoke behind their permissions;
  - member rows show a status badge and suspend (dialog with optional reason) or reinstate per record flags;
  - the members query includes suspended members.

  Verify with `npm run check`, `npm run types:check`, `npm run build` and an HTTP test of the settings page props: status, `canSuspend` and `canReinstate`.
- [x] 5.2 Update the users table (a "Suspended" status), the create-user form (the "Invite to this organization instead" action from the `existingAccount` flash), and the dashboard, no-organization and login invitation components (invitee-based props). Add every new string to `lang/en.json` and `lang/bn.json`. Verify with the frontend checks, the language parity test, and `UserPagesHttpTest` and dashboard prop tests.

## 6. Documentation and verification

- [x] 6.1 Update `README.md`:
  - inviting by mobile number;
  - resend, suspend and reinstate;
  - the migration note on deleted email invitations.

  Update `docs/architecture.md`:
  - invitations bound to the invitee;
  - codes never in organization pages;
  - active-owner counting.

  Verify by reading the changed sections against the specs.
- [x] 6.2 Run Pint, Larastan, `npm run check`, `npm run types:check`, `npm run build`, the touched test folders (`tests/Feature/Organizations`, `Users`, `Access`, `Audit`, `Tenancy`, `Auth`, `Demo`, `tests/Migrations`, `tests/Unit`, `tests/Arch`), `--group=isolation`, and `openspec validate memberships-and-invitations --strict`. Then check against the running app:
  - the owner invites the training manager of the second organization by mobile number;
  - the invitation shows on that person's dashboard and the SMS appears in the log;
  - resending makes the first link fail;
  - the administrator suspends and reinstates a teacher;
  - `lms:audit:verify` reports all chains intact.

## Workflow follow-up

- Archive the change after review, syncing the new `invitations` spec and the four modified specs.

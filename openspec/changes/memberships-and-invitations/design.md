# Design

## Context

What exists today (see proposal.md, "Why", for the problem):

- **`invitations` table:** `email`, `role_id`, a 64-character `code`, `invited_by`, `expires_at`, `accepted_at` and `public_id`.
  - `Invitation::getRouteKeyName()` returns `code`, so organization routes and the settings page props carry the secret code.
  - `InvitationCodes::pendingFor()` finds invitations by the signed-in user's email.
  - `ValidInvitation` compares emails.
  - Cancelling and declining delete the row. A daily scheduled call deletes expired rows.
- **`OrganizationInvitation` notification:** mail only. It links to `/login?invitation=<code>`.
- **SMS:** `App\Support\Sms\SmsSender::send(string $mobileE164, string $message)` already exists for passcodes. Locally it uses the log driver.
- **Memberships:** they carry `status` (`MembershipStatus::Active|Suspended`). `ResolveOrganization` answers 404 for a suspended membership. Nothing can change the status yet.
- **Access layer:**
  - `Guard::assertCanManage()` requires the target to be an *active* member, and compares permission sets through `Access::permissionsIn()`, which is membership-first. A suspended target therefore has no permissions.
  - `MemberRoles::lockOwners()` counts every owner-role assignment, suspended or not.
- **`CreateUser`:** throws `MobileNumberTaken`, and `UserController::store` turns it into a field error.

## Goals / Non-Goals

**Goals:**

- Bind invitations to an account (its user id), with the mobile number kept only for display and the audit log.
- Never send invitation codes to organization pages.
- Suspend and reinstate through Actions that use the same Guard rules as removal, with an owner count that only counts active owners.
- One delivery path for invitation notices (SMS, mail when an email exists, in-app), dispatched after commit.

**Non-Goals:**

- Invitations to numbers with no account, bulk import, account-level suspension, and MFA or SSO checks on switching (see the proposal).
- Revoking sessions or API tokens on suspension. The resolver already refuses the next request, and SCIM-driven deprovisioning (SSO-05) will add token revocation.
- Notifying the suspended person.

## Decisions

### 1. Invitations reference the invitee's account

The migration adds two columns, `invitee_id` and `mobile`.

**`invitee_id`:**
- A foreign key to `users`, cascading on delete, indexed with `organization_id`.
- Acceptance, decline and the pending list all match on `invitee_id`.

**`mobile`:**
- The normalized E.164 number as typed.
- It is display text only: the settings list and the audit log show it.

**Why the user id and not the number:** it survives a mobile correction (see the spec scenario). It also keeps the binding with the account itself, the way a signed-in session is bound.

**Alternative considered:** match by `users.mobile` at accept time. Rejected: a corrected number would orphan the invitation, and a number reassigned to another account would hijack it.

The `email` column is dropped. The migration's `up()`:
1. adds the columns as nullable;
2. fills them from `users` matched on `LOWER(email)`;
3. deletes rows with no match;
4. makes `invitee_id` not null;
5. drops `email` and its index.

`down()` re-adds `email` from the invitee's email (or an empty string) and drops the new columns. A test in `tests/Migrations` covers the round trip, like the roles migration.

### 2. Who can be invited

`CreateInvitationRequest`:
- parses the number with `MobileNumber::parse` (the same as the sign-in form) and finds the account with `User::findByMobile`;
- answers the field errors from the spec (no account, already active, suspended, pending invitation);
- passes the `User` to the action.

`CreateInvitation::handle($actor, $organization, User $invitee, Role $role)` then:
1. locks the invitee's `users` row (`lockForUpdate`) so two simultaneous invitations cannot both pass the pending check, and re-checks membership and pending state inside the transaction (domain exceptions);
2. runs `Guard::assertCanGrant`.

**Why lock the user row:** it is portable across MariaDB and MySQL. A partial unique index on pending rows is not.

**Enumeration trade-off:** the "no account uses this number" error tells an inviter whether an account exists. "Add user" already reveals this through `MobileNumberTaken`, and only people holding "create invitations" can ask. Rate limits bound probing (decision 7).

### 3. Delivery

`OrganizationInvitation` goes to the invitee as a notifiable, with these channels:
- a new `SmsChannel`, which calls `SmsSender` with `toSms()`;
- `mail`, only when `$invitee->email` is set.

The notification is dispatched with `DB::afterCommit` (as today).
- **Message:** names the inviter and the organization, and links to `route('login', ['invitation' => $code])`.
- **Signed-in person following the link:** the dashboard lists their pending invitations, as today.
- **In-app:** `InvitationCodes::pendingFor()` switches to `invitee_id`.

### 4. Codes stay out of organization pages

`Invitation::getRouteKeyName()` becomes `public_id`. Organization routes then bind `{invitation}` by public id through the tenant-scoped query. The settings page props expose `publicId` and drop `code`.

Accept and decline keep their `/invitations/{code}` routes outside the organization prefix, resolved through `InvitationCodes::find()`, and only the invitee can act. The dashboard props for the invitee keep the code, because the invitee needs it to respond.

The isolation sweep fixture for `invitation` changes to `public_id`.

### 5. Resend

`ResendInvitation::handle($actor, $organization, $invitation)` runs in a transaction.

**Checks**, in this order:
1. the invitation is not accepted;
2. `last_sent_at` is more than 60 seconds ago (a new nullable column, set on create and resend). Otherwise it throws `InvitationResentTooSoon`, a domain exception that becomes the usual 409 or error toast;
3. `Guard::assertCanGrant` for the role is checked again, because the actor's permissions may have changed.

**Then it:**
- sets a new `code` (`Str::random(64)`), `expires_at` = now + 3 days and `last_sent_at` = now;
- records `InvitationResent` (`invitation.resent`, group Invitations) with metadata `{expires_at}`;
- sends the notice after commit.

**Why replace the code:** a resend usually means the first message went astray. Replacing the code makes sure only the newest link works.

**Route:** `POST settings/organization/invitations/{invitation}/resend`, authorized by the `inviteMember` ability ("create invitations").

### 6. Suspend and reinstate

Two actions, `SuspendMember::handle($actor, $organization, $target, ?string $reason)` and `ReinstateMember`, each in a transaction.

**Checks:**
1. Lock the owner count through `MemberRoles::lockOwners()`.
2. Apply the ownership order from `RemoveMember`:
   - when the target is the actor and is the only active owner, throw `ownerRequired` first;
   - otherwise call `Guard::assertCanManageMembership($actor, $organization, $target)`;
   - then, when suspending an owner, make sure another active owner remains.

**Then:**
- Update the membership `status`.
- Record `MemberSuspended` or `MemberReinstated`, both new security events in the Membership group:
  - changes `{status: active → suspended}` (or the reverse);
  - metadata `{reason}` (trimmed, at most 500 characters, optional).
- Suspending an already suspended member, or reinstating an active one, records nothing and returns quietly. This makes both actions idempotent.

**Guard changes:**
- **New `assertCanManageMembership()`:** it is like `assertCanManage()`, but accepts a target whose membership is active or suspended. It compares the actor's permissions with the permissions of the roles the target *holds*, read through `MemberRoles` and ignoring membership status. Otherwise an administrator could reinstate a suspended owner, because a suspended target looks permission-less.
- **`lockOwners()` counts active owners only:** the change joins `memberships` with status active. This also changes `RevokeRole` and `RemoveMember`, which is the spec scenario "Suspended owner does not count".

**Routes:**
- `POST settings/organization/members/{user}/suspension` suspends, with an optional `reason`.
- `DELETE settings/organization/members/{user}/suspension` reinstates.
- Both are authorized by a new `suspendMember` policy ability backed by "manage members", like the existing `removeMember`.
- `{user}` binds by `public_id` to members of the current organization, suspended ones included.

**Alternative considered:** a single PATCH that sets the status. Rejected: two named actions give clearer audit entries and authorization.

### 7. Rate limits

A named limiter, `invitations`, allows 10 per minute per user id. It applies to the create and resend routes. The per-invitation 60-second cooldown (decision 5) sits on top of it.

**Why per user rather than per IP:** staff often share an office address.

### 8. Session rotation on switch

In `ResolveOrganization`, before writing `SESSION_KEY`: when the session already holds a *different* organization id, call `$request->session()->migrate(true)`.
- This gives a new session id and deletes the old one, but keeps the session data and the CSRF token. Open forms in other tabs keep working.
- There is no rotation on the first organization after sign-in, because sign-in already regenerates the session.

### 9. "Add user" offers the invitation

When `UserController::store` catches `MobileNumberTaken`:
- it returns the field error as today;
- when the actor may invite, it also flashes `existingAccount: {mobile}` (the normalized number the administrator typed).

The create-user form then shows an "Invite to this organization instead" action. It posts to the invitation route with that mobile and the role chosen in the form. The invitation route redirects to the organization settings page, where the pending invitation is listed, with a toast. No new endpoint is needed.

### 10. Frontend

**Invite modal:** a mobile field (`type="tel"`, through `components/form/field.tsx`) replaces email.

**Invitation rows:**
- show the mobile, role and expiry;
- offer resend and revoke behind `can.inviteMember` and `can.cancelInvitation`.

**Member rows:**
- get a status badge;
- the menu offers suspend (a dialog with an optional reason), reinstate or remove, per record flags `canSuspend` and `canReinstate` computed with the Guard;
- the members query includes suspended members.

**Users table:** shows "Suspended" for suspended members. A suspended member's user page can be opened (the user policy's `view` accepts a membership of any status) but is read-only: role, password and mobile changes wait until they are reinstated.

**Other screens:** the dashboard, no-organization and login invitation components read the new invitee-based props.

New strings go into en.json and bn.json.

## Risks / Trade-offs

- **[Pending email invitations with no matching account are deleted by the migration]** → There is no production data yet. The migration reports how many rows it removed, and the README notes it.
- **[A suspended member keeps sessions and tokens]** → Every organization route is refused through the resolver, so there is no access. Token revocation comes with API and SCIM work (SSO-05).
- **[Session `migrate(true)` on every switch can race with two tabs in different organizations]** → Each response carries the new cookie and the CSRF token is unchanged, so requests keep working. The cost is extra session writes only.
- **[SMS cost and abuse]** → Rate limits per user, a cooldown per invitation, and only holders of "create invitations" can send.
- **[`lockOwners` semantics change affects existing role and removal rules]** → The existing Access, RoleActions and OrganizationMember tests run against the new count, plus new scenarios with a suspended owner.

## Migration Plan

1. Deploy the code and run `php artisan migrate`. The invitations migration moves rows to `invitee_id` and `mobile`, and adds `last_sent_at`.
2. No permission sync is needed: no new permissions are added. Suspension uses "manage members" and resend uses "create invitations".
3. **Rollback:** `php artisan migrate:rollback --step=1` restores `email` from the invitee's email. Invitations created after the deploy roll back with their invitee's email, or an empty string when the account has none.

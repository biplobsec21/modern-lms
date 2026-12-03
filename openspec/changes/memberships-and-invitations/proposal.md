# Proposal: memberships and invitations

## Why

Phase 1 sub-task 1.4 asks that administrators invite people, resend and revoke invitations and suspend memberships, and that one account can belong to several organizations (ORG-05, ORG-06, ACC-04, ACC-05, ACC-07). Part of this exists from the starter kit and the tenancy change, but it does not fit the product:

- Invitations go to an email address and can only be accepted by a signed-in account with that email. Sign-in is by mobile number and email is optional (ACC-01), so most people cannot be invited at all.
- The invitation link does not use the mobile number, so it is not bound to the address people actually sign in with (SEC-16).
- A membership can be stored as suspended, but nobody can suspend or reinstate one.
- Invitations cannot be resent.
- Adding someone who already has an account in another organization fails with "This mobile number already belongs to an account".

The roles change is archived, so memberships can now use role grants and the Access layer.

## What Changes

- **BREAKING** Invitations are addressed to a mobile number instead of an email address.
  - They reach only an existing account: the one that uses that number.
  - The invitation is tied to that account. The person sees it on their dashboard and gets an SMS. They also get an email if their account has one.
  - Only that account can accept or decline it.
  - Inviting a number with no account is refused with a pointer to "Add user".
  - Pending email invitations are moved to the account that uses that email. Invitations no account matches are deleted.
- **Resend an invitation:** this renews the expiry, replaces the secret code (so the old link stops working) and sends the notice again. A short cooldown limits it.
- **Revoke an invitation:** this is today's "cancel", unchanged except that it applies to mobile-addressed invitations.
- **Suspend and reinstate memberships**, on the organization settings members list:
  - A suspended member is refused at once and keeps their role assignments and records (ACC-07, business rule 2).
  - Reinstating restores access with the same roles.
  - The same limits as removal apply: not yourself, not someone who holds a permission you lack, and never the last active owner.
- **Add user with a number that already has an account** offers to invite that account to the organization instead.
- **Session rotation:** the session is rotated when a person opens a different organization from the one they used last (SEC-05).
- **Rate limits** on creating and resending invitations (SEC-04).
- **New audit entries:** invitation resent, member suspended and member reinstated (AUD-01).
- **Out of scope:**
  - bulk import of users (ORG-06), which gets its own change;
  - suspending a whole account across organizations (ACC-07, account level), which belongs to the platform console (1.9);
  - per-organization MFA or SSO on switching (ACC-12), which belongs to 1.3;
  - inviting people who have no account. With no public signup, new people are created through "Add user".

## Capabilities

### New Capabilities

- `invitations`: inviting an existing account to an organization by mobile number with a role, delivering the notice, accepting or declining, resending, revoking, expiry, binding to the invited account, and rate limits.

### Modified Capabilities

- `organizations`:
  - Membership status gains suspension and reinstatement by members holding "manage members".
  - Switching rotates the session.
  - The settings page lists each member's status and offers suspend and reinstate.
- `access-control`: "Organization always has an owner" now means an *active* owner, so suspending the last active owner is refused.
- `user-administration`: "Administrators create users" offers an invitation when the number already belongs to an account.
- `audit-log`: "Organization actions are audited" adds invitation resent, member suspended and member reinstated.

## Impact

- **Database:** an `invitations` migration adds `mobile` and `invitee_id`, moves existing rows and drops `email`.
- **Backend:**
  - `Invitation` model, `InvitationCodes`, `CreateInvitation`, `AcceptInvitation`, `DeclineInvitation`;
  - new `ResendInvitation`, `SuspendMember` and `ReinstateMember` actions;
  - `Guard` handles suspended targets;
  - `ResolveOrganization` rotates the session.
- **Notifications:** `OrganizationInvitation` gains an SMS channel through `SmsSender`.
- **Validation:** `UniqueInvitation` and `ValidInvitation` rules, and the requests and routes in `routes/organization.php` (resend, suspend, reinstate).
- **Frontend:**
  - the invite modal takes a mobile number;
  - the invitations list gets a resend action;
  - the members list shows status with suspend and reinstate;
  - the Add user form offers the invitation;
  - the dashboard and no-organization page list pending invitations by account.
- **Other:** `AuditAction`, lang files (en and bn), the demo seeder (if needed), tests (including the isolation sweep fixtures for new routes) and the README.
- **Dependencies:** none new. SMS uses the existing `SmsSender` (log driver locally).

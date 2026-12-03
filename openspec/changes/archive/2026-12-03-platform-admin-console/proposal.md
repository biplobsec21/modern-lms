# Proposal

## Why

Today the only way to create an organization is the `lms:create-admin` command. Nothing can suspend, reactivate or archive one, and platform staff have no authority of their own: the demo "platform administrator" is just an organization administrator. Phase 1 cannot close without:

- a platform console (ORG-01, ORG-08);
- platform authority kept separate from organization roles (ROL-12);
- a controlled, visible way for support staff to look at an organization when its owners ask for help (PRV-16, AUD-06, AUD-08).

## What Changes

- **Platform authority (ROL-12).** Platform roles kept on the user, apart from organization roles: platform administrator and platform support.
  - An operator grants and revokes them with a console command; no page can grant them.
  - Holding a platform role gives no organization membership and no organization permission.
- **Mandatory two-factor authentication for platform staff (ACC-02, SEC-03).** Platform staff must confirm two-factor authentication before they can use any console page or a support view. Until then, the console sends them to set it up.
- **Platform console** at `/platform/...`, outside every organization's address:
  - a list of organizations with status, owner count and creation date;
  - creating an organization together with its first owner (the same rules as `lms:create-admin`);
  - suspending (reason required), reactivating and archiving (reason required) an organization.
  - These status changes keep every record (ORG-08). They take effect on the members' next request and are recorded in the organization's audit history.
  - Changing status or creating an organization asks the staff member to confirm their password first (SEC-05).
- **Support grants (PRV-16):**
  - **Request:** platform staff request access to one organization with a reason and a duration of 1 to 24 hours.
  - **Approval:** the organization's owners are told by SMS and email and in the app. One owner approves or denies the request on a new "Support access" settings page. The duration starts at approval.
  - **Ending:** owners can end an active grant early. The requester can cancel a pending request. An undecided request lapses after 24 hours.
  - **Visibility:** the organization sees all its grants, past and present.
- **Read-only support view.** While a grant is active, its holder can open that organization's pages:
  - as a read-only visitor, with a persistent banner naming the grant and its end time;
  - limited to a fixed set of view permissions that never includes learner content;
  - every request that would change something is refused and recorded;
  - every page visit is recorded in the organization's audit history under the grant.
- **Audit (AUD-06, AUD-08):**
  - new entries for organization status changes, for each step of a grant, for support visits and for refused changes;
  - every entry written under a grant carries the grant;
  - granting or revoking a platform role is recorded in the platform history.
- **Landing after sign-in.** Platform staff with no active organization land on the console instead of the "no organization" page.
- **Demo.** The demo platform administrator holds the platform administrator role instead of an organization role, and is no longer a member of the demo organization. **BREAKING** for anyone relying on that persona's old organization access.

## Capabilities

### New Capabilities

- `platform-administration`: covers
  - platform roles and how operators grant them;
  - the two-factor requirement for platform staff;
  - the platform console;
  - organization lifecycle changes (create, suspend, reactivate, archive) made from it.
- `support-access`: covers
  - support grants: request, owner approval or denial, early end, expiry, visibility to the organization;
  - the read-only support view;
  - the auditing of grants and of their use.

### Modified Capabilities

- `organizations`:
  - platform administrators can also create organizations;
  - the lifecycle requirement gains reactivation and the guarantee that status changes keep records;
  - landing after sign-in covers platform staff.
- `access-control`: the authorization order admits an active support grant, in place of a membership, for read-only permissions only.
- `tenant-isolation`: an organization page is open to a non-member only through an active support grant for that organization; any other grant, or a lapsed one, still answers "not found".
- `audit-log`:
  - organization status changes and support grant events are added to the audited actions;
  - entries made under a support grant carry it;
  - platform role changes go to the platform history.
- `demo-accounts`: the demo platform administrator holds the platform administrator role and no organization membership.

## Impact

- **Database:**
  - a platform role column on `users`;
  - a new `support_grants` table, owned by the organization, with a public identifier;
  - status-change columns on `organizations`: when the status last changed, and by whom.
- **Backend:**
  - Actions:
    - `ChangeOrganizationStatus`;
    - `RequestSupportGrant`, `ApproveSupportGrant`, `DenySupportGrant`, `EndSupportGrant`, `CancelSupportGrant`;
    - `GrantPlatformRole`, `RevokePlatformRole`.
  - Middleware:
    - `ResolveOrganization` admits support visits;
    - a new middleware requires confirmed two-factor authentication on platform routes.
  - `Access` gains support-view permissions.
  - `AuditLog` fills `support_grant_id`.
  - New audit actions.
  - Notifications to owners.
  - New routes:
    - `routes/platform.php` under `/platform`;
    - a "Support access" page under organization settings.
  - `ReservedSlugs` already reserves fixed top-level paths, so `platform` is reserved automatically.
- **Frontend:**
  - a `resources/js/features/platform/` folder with the console pages;
  - a support-access page and modals in `features/organizations/`;
  - a shared support banner in `components/`;
  - new language keys in English and Bangla.
- **Tests:**
  - feature tests for each action, including the denied cases;
  - isolation tests for support visits;
  - the arch allow-list, if the organization list needs a named cross-organization read.
- **Docs and config:**
  - `docs/architecture.md` gains a "Platform staff and support access" section;
  - README and `config/demo.php` are updated;
  - `lms:create-admin` stays as the operator's path for the first organization.

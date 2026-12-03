# Tasks

## 1. Platform roles

- [x] 1.1 Add the migration for nullable `users.platform_role`, the `PlatformRole` enum (Administrator, Support, with en/bn labels), the `platform_role` cast on `User`, and the helpers `isPlatformStaff()` and `isPlatformAdministrator()`. Keep the column out of `$fillable` (design decision 1).
  Verify:
  - a migration test covers up and down;
  - a test shows a profile update carrying `platform_role` leaves it unchanged (scenario "Role in a request").
- [x] 1.2 Add the platform `AuditAction` cases `platform.role_granted` and `platform.role_revoked` (`isPlatform()` true), the Actions `GrantPlatformRole` and `RevokePlatformRole`, and the command `lms:platform-staff {mobile} {role?} {--revoke}`.
  Verify with `tests/Feature/Platform/PlatformStaffCommandTest.php`:
  - grant, change and revoke, each with one platform entry with "system" as actor and none in any organization's history;
  - an unknown mobile number errors, and no account is created;
  - an invalid role name is refused;
  - the arch `AuditTest` passes.

## 2. Console access and two-factor gate

- [x] 2.1 Add the middleware `EnsurePlatformStaff` (404 without a platform role) and `EnsurePlatformTwoFactor` (redirect to `security.edit` with a flash message unless `two_factor_confirmed_at` is set). Add `routes/platform.php`, required from `web.php` before `organization.php`, with `GET /platform` redirecting to the organization list. Add `PlatformPolicy` (administrator-only abilities). Add a platform layout in `resources/js/features/platform/` (sidebar: Organizations, Support access; no organization switcher).
  Verify with `tests/Feature/Platform/ConsoleAccessTest.php`:
  - owner without a platform role → 404;
  - guest → sign-in;
  - staff without two-factor → redirect to security, with no console props;
  - two-factor disabled afterwards → redirect;
  - role revoked → next request 404;
  - `platform` is a reserved slug.
- [x] 2.2 Change landing after sign-in (`RedirectsToCurrentOrganization` and `NoOrganizationController`): platform staff with no active membership go to `/platform`.
  Verify with tests for the scenarios "Platform staff without an organization" and "Platform administrator signs in" (two-factor setup first), and confirm the existing landing tests still pass.

## 3. Organization list and creation

- [x] 3.1 Add `App\Support\Platform\OrganizationDirectory`, which lists organizations with active owner and member counts through `Tenancy::acrossOrganizations()`, and put it on the arch allow-list with a reason. Add `GET /platform/organizations` (search by name or slug, status filter, 25 per page, newest first) and its page with a table, filters and status badges.
  Verify with `tests/Feature/Platform/OrganizationListTest.php`:
  - filter and search;
  - the props hold no member names, mobile numbers or numeric ids;
  - a support person sees the list without create or status controls.
- [x] 3.2 Extend `CreateOrganizationOwner` with an optional email and an optional acting user: the console records the administrator as actor, the command keeps "system". Add the routes `GET/POST /platform/organizations/create` behind `password.confirm`, a form request (name, owner name, mobile, optional email, temporary password with `Password::defaults()`), and the create page using `components/form/field.tsx`.
  Verify with `tests/Feature/Platform/CreateOrganizationTest.php`:
  - "New organization": active, single owner, `must_change_password`, entry with the administrator as actor;
  - "Number already belongs to an account": field error, nothing created;
  - invalid mobile number;
  - support person refused (403);
  - password confirmation required;
  - the existing `CreateAdminCommandTest` still passes.

## 4. Organization status changes

- [x] 4.1 Add the migration for `organizations.status_changed_at` and `status_changed_by` (nullable). Add `OrganizationStatus::canMoveTo()` with the transitions in design decision 4, and the organization `AuditAction` cases `organization.suspended`, `organization.reactivated` and `organization.archived` (en/bn labels, `organization` group).
  Verify with a unit test of every allowed and refused transition.
- [x] 4.2 Add the `ChangeOrganizationStatus` Action: lock the row, check the transition, require a reason for suspend and archive, write the status fields, end open support grants (wired in 5.3), and record the entry with old and new status and the reason, in one transaction. Add `PUT /platform/organizations/{organization:public_id}/status` behind `password.confirm` and `can:`, a form request, and a status-change modal with a reason field on the list page.
  Verify with `tests/Feature/Platform/OrganizationStatusTest.php`:
  - suspend, then a member's next request gets the unavailable page;
  - reactivate, then pages work;
  - archive without a reason gives a field error;
  - "Change that is not allowed";
  - support person refused;
  - owner sees the entries in their organization's history;
  - ORG-08: member, role, period and logo counts and values are unchanged after archive and reactivate.

## 5. Support grant records and actions

- [x] 5.1 Add the `support_grants` migration and the `SupportGrant` model (`BelongsToOrganization`, `HasPublicId`, `public_id` route key, `state()` deriving pending/lapsed/active/expired/denied/cancelled/ended), plus the enums `SupportGrantStatus` and `SupportGrantEndReason` and a factory with states (design decision 5). Use `foreignForOrganization` for the organization link.
  Verify:
  - a migration test covers keys and rollback;
  - `SchemaIsolationTest` and `CompositeForeignKeyTest` pass;
  - a unit test of `state()` at the boundaries: 24 h lapse, `ends_at` exactly now.
- [x] 5.2 Add the `support` `AuditActionGroup` and the organization `AuditAction` cases `support.requested`, `support.approved`, `support.denied`, `support.cancelled`, `support.ended`, `support.page_viewed` and `support.change_refused` (security event). Add en/bn labels and map `SupportGrant` in `AuditSubject` as `'support_grant'`.
  Verify that the arch audit tests and the language-key parity test pass.
- [x] 5.3 Add the Actions `RequestSupportGrant` (active organization, reason ≥ 10 chars, 1–24 h, one open grant per person and organization under a lock), `ApproveSupportGrant` (owner, not the requester, not lapsed; sets `starts_at`/`ends_at`), `DenySupportGrant` (optional note), `EndSupportGrant` (owner) and `CancelSupportGrant` (requester: a pending grant becomes cancelled, an active one is ended by the requester). Wire `ChangeOrganizationStatus` to end open grants with `organization_status`.
  Verify with `tests/Feature/Support/SupportGrantActionsTest.php`, one test per scenario in the "Requesting", "Owners approve or deny" and "Grants end early or lapse" requirements:
  - approval at 10:30 for 4 h ends at 14:30 (use `travelTo`);
  - an administrator refused;
  - the requester who is also an owner refused;
  - a double approval yields one entry;
  - suspension ends both grants.
- [x] 5.4 Add the notification `SupportAccessRequested` (SMS through `SmsChannel`, mail when an email is set; the link goes to the Support access page), sent after commit to active owners only.
  Verify with `Notification::fake()`:
  - two active owners notified, the suspended owner not;
  - no notification when the request transaction rolls back;
  - the message names the requester, the reason and the duration.

## 6. Owner Support access page

- [x] 6.1 Add `SupportGrantPolicy` (view: owner or `ViewAudit`; decide or end: owner). Add the routes `GET /{organization}/settings/support-access` and `POST .../{supportGrant:public_id}/approve|deny|end` in `routes/organization.php`, and a controller that only calls the Actions. Add the page and its components in `features/organizations/components/support-access-*` (grant table with state badges, approve/deny/end modals with the note field via `field.tsx`) and a link in the settings navigation for permitted people.
  Verify with `tests/Feature/Support/SupportAccessPageTest.php`:
  - owner sees the pending request with actions;
  - an auditor custom role sees the list without actions;
  - a learner gets 403;
  - an organization B owner approving an organization A grant gets 404;
  - page props use public ids only.

## 7. Staff support page in the console

- [x] 7.1 Add `App\Support\Platform\StaffSupportGrants`, which lists the signed-in person's own grants across organizations (on the arch allow-list). Add `GET/POST /platform/support` (POST behind `password.confirm`) and `DELETE /platform/support/{supportGrant:public_id}`, plus the page: own grants with state, start and end, the owner's note, "Open" for active grants, "Cancel" for pending or active ones, and a request modal with organization, reason and hours.
  Verify with `tests/Feature/Platform/StaffSupportPageTest.php`:
  - only the person's own grants are listed;
  - a request with 25 hours gives a field error;
  - cancel a pending grant;
  - cancelling a colleague's grant gives 404;
  - "Open" links to the organization's dashboard.

## 8. Read-only support visits

- [x] 8.1 Add the scoped `App\Support\Access\SupportVisit` and `SupportGrants::activeFor()`. Extend `ResolveOrganization` (design decision 6): after the failed membership check, look up an active grant, enforce two-factor, refuse non-GET/HEAD with 403 and a `support.change_refused` entry, set the current organization and URL defaults without remembering the organization or writing the session key, and record `support.page_viewed` (route name and path, no query string).
  Verify with `tests/Feature/Support/SupportVisitTest.php`:
  - an active grant opens the dashboard;
  - pending, denied, cancelled, lapsed, expired or ended grants → 404;
  - a colleague's grant → 404;
  - a form submit → 403, nothing changed, a refusal entry, and a security log line;
  - own account settings still work;
  - two visits produce two entries;
  - no landing on the organization after sign-in.
- [x] 8.2 Add `Permission::isSupportViewable()` (match without default: `ViewUsers`, `ViewPermissionMatrix`, `ViewAudit`) and `Permission::supportViewSet()`. Extend `Access::load()` to return the set for a grant holder without membership.
  Verify with `tests/Unit/Access/SupportViewSetTest.php`:
  - an arch-style assertion that no `:manage`, `:create`, `:update`, `:delete`, `:export` or `:reset-password` permission is in the set;
  - `Access` returns "no" for `UpdateOrganization` and for organization B;
  - `isOwner` is false for a grant holder;
  - users page shown without controls;
  - audit export refused;
  - profile form refused.
- [x] 8.3 Make `AuditLog` fill `support_grant_id` from `SupportVisit` for entries of the grant's organization, and show a "Support grant" badge with public id and reason in the audit history entry details.
  Verify:
  - "Entry under a support grant" and "Entry outside a support grant";
  - platform entries never carry it;
  - `lms:audit:verify` reports the chains intact after a support visit.
- [x] 8.4 Share `supportVisit` from `HandleInertiaRequests`, with `currentOrganization` built for the visited organization and the switcher excluding it. Add `components/layout/support-banner.tsx` (cannot be dismissed, shows the end time in the organization's time zone, "Leave support view" link) rendered by the app layout.
  Verify:
  - a feature test that the props are present only during a visit;
  - `npm run check` and `npm run types:check` pass.

## 9. Isolation suite

- [x] 9.1 Extend `tests/Feature/Tenancy/Support.php` with a platform support person holding an active grant for organization A, and add `tests/Feature/Tenancy/SupportAccessIsolationTest.php` (group `isolation`):
  - the person gets 404 on every organization B GET route;
  - walking every organization A GET route as the grant holder writes no entry other than `support.page_viewed` and returns no organization B marker;
  - every organization A non-GET route returns 403 with nothing changed;
  - the console list and staff grants pages carry no organization member markers.
  Verify with `herd php artisan test --group=isolation`.

## 10. Demo persona and documentation

- [x] 10.1 Change the `config/demo.php` persona to `'platform_role' => 'administrator'` and update `DemoSeeder`: grant the platform role and remove a leftover demo membership, idempotently.
  Verify with `tests/Feature/Demo/DemoSeederTest.php`:
  - "Demo platform administrator", including a re-run that finds an old membership;
  - "Demo platform administrator signs in" lands on two-factor setup.
- [x] 10.2 Document the work:
  - a "Platform staff and support access" section in `docs/architecture.md`: authority, two-factor gate, grant lifecycle, admission and audit;
  - README: the `lms:platform-staff` command, the demo persona change, and the note that platform staff should not hold organization memberships in production;
  - `CLAUDE.md` demo line if it changes.
  Verify that the documented commands run as written.

## 11. Integration checks

- [x] 11.1 Run the relevant tests, `herd php artisan test --group=isolation`, Pint and Larastan on the changed files, and `npm run check`, `npm run types:check` and `npm run build`. All must pass.
- [x] 11.2 Browser check with throwaway users on subdomains:
  - a platform administrator enrolls TOTP, creates an organization, suspends and reactivates it;
  - support person requests a grant;
  - the owner approves;
  - support person opens the organization and sees the banner, read-only users and audit pages;
  - a submit is refused;
  - the owner ends the grant and support person's next page is 404;
  - the owner's audit history shows the whole sequence.
  Clean up afterwards and run `lms:audit:verify`.

## Workflow follow-up

- Archive the change after review, syncing the specs.

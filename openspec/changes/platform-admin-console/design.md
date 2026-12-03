# Design

## Context

See `proposal.md` for the motivation. The parts of the current code that shape this design:

- **Organization access.**
  - `ResolveOrganization` answers 404 to anyone without an active membership and renders `organizations/unavailable` (403) for a non-active organization.
  - It sets `CurrentOrganization`, writes `current_organization_id` to the session, calls `rememberOrganization()` and sets `URL::defaults`.
- **Permissions.**
  - `App\Support\Access\Access` is the only place that answers permission questions.
  - `load()` returns no permissions without an active membership.
  - Policies and the shared `permissions` prop all go through it.
- **Audit.**
  - `AuditLog::record()` and `recordPlatform()` write hash-chained entries.
  - The `support_grant_id` and `impersonator_id` columns exist but are always null; the comment points at 1.9.
  - `isSecurityEvent` actions are mirrored to `SecurityLog` after commit.
- **Organization creation.** `CreateOrganizationOwner` creates the organization and a new owner with a temporary password. It is used only by `lms:create-admin`.
- **Tenancy.**
  - `Membership` uses `BelongsToOrganization`, so any count across organizations needs `Tenancy::acrossOrganizations()` from a class on the allow-list in `tests/Arch/TenancyTest.php`.
  - `ReservedSlugs` reserves every fixed top-level path, so a `/platform` prefix is reserved automatically.
- **Account security.** Two-factor authentication (Fortify) and passkeys exist. The security settings page (`security.edit`) is behind `RequirePassword`. Nothing requires two-factor authentication today.
- **Demo.** `config/demo.php` gives the demo platform administrator the organization `administrator` template "until platform administration has its own authority".

## Goals / Non-Goals

**Goals:**

- Platform staff are a separate authority (ROL-12). The only path into organization data is an active support grant (PRV-16), enforced in the same two places as membership: `ResolveOrganization` and `Access`.
- Read-only is guaranteed by the request method, not only by permissions, so a forgotten policy cannot open a write path.
- Every support visit and refusal lands in the organization's own hash-chained history, carrying the grant.

**Non-Goals:**

- Impersonation (ACC-13): the `impersonator_id` column stays unused.
- Write-capable support grants. "Read-only by default" is the only mode built now; a grant has no scope field yet.
- Requiring two-factor authentication for organization owners and administrators. ACC-02 asks for it too, but it changes sign-in for every organization; it gets its own change.
- A platform audit history page in the console. Platform entries are written now; reading them stays with `lms:audit:verify` and the database.
- Custom domains, billing reasons, organization deletion.
- Owner approval rules such as "two owners must approve".

## Decisions

### 1. Platform role is a column on `users`, granted only by command

- **Storage:**
  - `users.platform_role`: nullable string, backed by enum `App\Enums\PlatformRole` with cases `Administrator` and `Support`.
  - It is not mass-assignable: it is left out of `$fillable` and set with `forceFill`.
- **Granting and revoking:**
  - Command `lms:platform-staff {mobile} {role|--revoke}`, calling the Actions `GrantPlatformRole` and `RevokePlatformRole`.
  - Each Action writes a platform audit entry (`platform.role_granted`, `platform.role_revoked`) with "system" as actor.
- **Effect:** the role is read from the database on each request (no caching in the session), so a revocation applies on the next request.
- **Alternative: a spatie role in a "platform team".** Rejected. The package's team id is the organization, and mixing a non-organization team into `CurrentOrganizationTeamResolver` would weaken the rule that permissions are evaluated only inside an organization.
- **Alternative: a separate `platform_staff` table.** Rejected as heavier with no benefit for two values.

### 2. Two-factor gate as middleware

- **`EnsurePlatformTwoFactor`:**
  - It applies to every `/platform` route, and `ResolveOrganization` runs the same check before admitting a support visit.
  - It requires `two_factor_confirmed_at` to be set.
  - Otherwise it redirects to `security.edit`, flashing a message that explains why.
- **What counts as two-factor:** a confirmed TOTP. Passkeys alone do not count yet: Fortify's flag is the only reliable "has a second factor" signal today.
- **Recent password confirmation:** Laravel's `RequirePassword` (`password.confirm`, timeout from `auth.password_timeout`) protects:
  - creating an organization;
  - changing an organization's status;
  - requesting a support grant.

### 3. Console routes and pages

- **Routes:** `routes/platform.php`, required from `web.php` before `organization.php`, under the `auth`, `EnsurePlatformStaff` and `EnsurePlatformTwoFactor` middleware.
  - `EnsurePlatformStaff` answers 404 to anyone without a platform role.
  - Administrator-only routes add a `can:` check against `PlatformPolicy`. It answers 403 for Support: they already know the console exists.
  - Routes:
    - `GET /platform` → redirects to the organization list;
    - `GET /platform/organizations` → list (search, status filter, paginated);
    - `GET /platform/organizations/create` and `POST /platform/organizations`;
    - `PUT /platform/organizations/{organization:public_id}/status`, with body `{status, reason}`;
    - `GET /platform/support`, `POST /platform/support`, `DELETE /platform/support/{supportGrant:public_id}` (cancel or give up).
- **Organization list:** read through `App\Support\Platform\OrganizationDirectory`. It counts active owners and members with `Tenancy::acrossOrganizations()` and is added to the arch allow-list. It returns only names, slugs, public ids, status, counts and dates.
- **Organization creation:** reuses `CreateOrganizationOwner`, extended with an optional email and an optional acting user, so the console records the administrator as actor while the command keeps "system".
- **Frontend:**
  - `resources/js/features/platform/`: pages `platform/organizations/index`, `platform/organizations/create` and `platform/support/index`, plus modals for status change and grant request.
  - The app layout, with a "Platform" section in the sidebar ("Organizations", "Support access") for staff. A separate layout was dropped during the build: the sidebar already hides the organization switcher for people without memberships, and one layout keeps the account pages in reach.
  - All fields go through `components/form/field.tsx`.

### 4. Organization status changes in one Action

- **`ChangeOrganizationStatus(actor, organization, target, reason)`:**
  - checks the allowed transition with `OrganizationStatus::canMoveTo()`: active→suspended, active→archived, suspended→archived, suspended→active, archived→active;
  - writes `status`, `status_changed_at` and `status_changed_by`;
  - ends open support grants with the end reason `organization_status`: an active grant becomes ended, a pending one cancelled, each with a `support.ended` entry;
  - records `organization.suspended`, `organization.reactivated` or `organization.archived` in the organization's history, all in one transaction.
- **ORG-08:** nothing is deleted or detached. A test snapshots counts before and after archive and reactivate.
- **Members** see the change on their next request, because `ResolveOrganization` already reads the status per request.

### 5. Support grants: one organization-owned table, derived state

- **Table `support_grants`** (uses `BelongsToOrganization`, composite foreign key with `foreignForOrganization` where it points at organization rows):
  - `id`, `public_id` (ULID), `organization_id`;
  - `requested_by` (user), `reason` (text), `duration_hours` (tinyint 1–24), `requested_at`;
  - `status`: stored as enum `SupportGrantStatus` with Pending, Approved, Denied, Cancelled, Ended;
  - `decided_by`, `decided_at`, `decision_note`;
  - `starts_at`, `ends_at`;
  - `ended_at`, `ended_by`, `end_reason`: enum with values owner, requester, organization_status.
- **Derived state:** `SupportGrant::state(now)` derives the visible state:
  - pending past 24 hours → **lapsed**;
  - approved with `now >= ends_at` → **expired**;
  - approved with `now < ends_at` → **active**.
  - No scheduler is needed, and access checks always compare against the clock (`ends_at > now()` in the query).
- **Actions:** `RequestSupportGrant`, `ApproveSupportGrant`, `DenySupportGrant`, `EndSupportGrant` (owner), `CancelSupportGrant` (requester: a pending grant becomes cancelled, an active one is ended by the requester).
  - Each locks the grant row (`lockForUpdate`) and re-checks its state, so a double approval or an approve/end race resolves to one outcome.
  - "One open grant" is checked under a lock on the requester's user row.
- **Approval:** the approver must pass `Access::isOwner` and must not be the requester.
- **Notifications:** `SupportAccessRequested`, through `SmsChannel` and mail like `OrganizationInvitation`, dispatched after commit to active owners. The link goes to the organization's Support access page, which needs sign-in and the owner role; the link grants nothing by itself.
- **Owner page:**
  - Route `GET /{organization}/settings/support-access` and `POST .../{supportGrant:public_id}/approve|deny|end` in `routes/organization.php`.
  - Authorized by a `SupportGrantPolicy`: view needs owner or `ViewAudit`; decide or end needs owner.
  - UI in `features/organizations/components/support-access-*`, linked from the organization settings navigation.
- **Alternative: an owner-held catalogue permission ("manage support access").** Rejected for now. The owner decided that owners approve, and a permission could be granted to custom roles, widening who may let platform staff in.

### 6. Support visit admission in `ResolveOrganization`

- **After the membership check fails**, the middleware asks `SupportGrants::activeFor(user, organization)`. That is a plain query, since `support_grants` is read inside `runAs(organization)`: the holder must be the user, the status approved, and `starts_at <= now < ends_at`.
  - No grant → 404, as today.
  - The organization is not active → the unavailable page, as for members. In practice grants are ended on suspension.
  - Two-factor is not confirmed → redirect to `security.edit`.
- **A request method other than GET or HEAD** is refused with 403: a `support.change_refused` entry is recorded (security event; metadata method and route name) and nothing else runs.
- **Otherwise:**
  - `SupportVisit` (a scoped singleton in `App\Support\Access`) is set with the grant;
  - the current organization and `URL::defaults` are set;
  - neither `rememberOrganization()` nor the session key is written, so the support view never becomes the person's landing organization or session organization;
  - a `support.page_viewed` entry is recorded with the route name and path (no query string, which may hold search terms) before `$next`.
- **Recording before running the page** means a page that errors is still logged as opened.
- **Downloads:** the file download route lives under `/{organization}/`, so downloads are admitted and recorded the same way.

### 7. `Access` gives grant holders a fixed view set

- **`Access::load()`:** when there is no active membership and `SupportVisit` holds an active grant for that organization, it returns `Permission::supportViewSet()`.
- **`Permission::isSupportViewable()`:** a `match` without a default arm, so every new permission must be classified. Today it returns true only for `ViewUsers`, `ViewPermissionMatrix` and `ViewAudit`.
- **Learner content** permissions will be classified false when they arrive, and an arch test asserts that no permission whose key ends in `:manage`, `:create`, `:update`, `:delete`, `:export` or `:reset-password` is in the set.
- **Membership wins** for platform staff who are also members: the grant path is consulted only when there is no active membership.
- **`hasRole` and `isOwner`** stay membership-only, so a grant holder never counts as an owner or administrator.

### 8. `AuditLog` fills `support_grant_id`

- `AuditLog::write()` reads `SupportVisit` and, when it holds a grant for the entry's organization, sets `support_grant_id`.
- Platform entries never carry it.
- `AuditChain` already includes the column in the hash.
- The audit history page shows a "Support grant" badge with the grant's public id and reason in the entry details.
- `AuditActionGroup` gains a `support` group for filtering.

### 9. Shared props and the banner

- **`HandleInertiaRequests` shares `supportVisit: {grant, organizationName, endsAt}`** (endsAt as ISO in UTC, formatted in the organization's time zone on the client) when `SupportVisit` is set.
  - `currentOrganization` is built from the resolved organization even though it is not in the person's `organizations` list.
- **Banner:** `components/app/support-banner.tsx`, rendered by the app layout above the header whenever `supportVisit` is present.
  - It cannot be dismissed and shows a "Leave support view" link to `/platform/support`.
  - The organization switcher hides the support organization.
- **Lifetime:** the banner's end time is display only. Expiry is enforced server-side on the next request.

### 10. Demo persona

- The `config/demo.php` persona entry gains `'platform_role' => 'administrator'` in place of `'role'`.
- `DemoUserSeeder` grants the platform role and removes any old membership the persona has in a demo organization (its role grants, then the membership): idempotent. The removal is not audited: it is console seeding of demo data, as the seeder's other writes are.
- The README and the persona table are updated; the persona must enroll a TOTP the first time it opens the console.

## Risks / Trade-offs

- [**A future organization page performs a write on GET.**] → Admission refuses non-GET methods. The project convention, and a route test, check that every organization `GET` route maps to a controller method without side effects. The isolation suite gains a test that walks every organization `GET` route as a grant holder and asserts no audit entry other than `support.page_viewed` was written.
- [**Audit volume from support visits**, with one entry per page and file, including Inertia partial reloads.] → Grants are rare, short and owner-approved. The volume is bounded by 24 hours of one person's browsing. Collapsing repeats would weaken "fully logged".
- [**A grant ends mid-visit, and the open page still shows data until the next request.**] → Accepted. No further data is served after the end time, and the banner shows the end time.
- [**Owners who never read SMS or email leave requests pending until they lapse.**] → Accepted. Lapsing after 24 hours fails safe; staff can request again.
- [**`two_factor_confirmed_at` is the only factor signal**, so a passkey-only staff member is blocked.] → Documented. The setup page explains it, and accepting passkeys is a later change.
- [**Platform staff who are also members could confuse support visits with membership.**] → Membership always wins and no banner shows. Platform staff should not be organization members in production; the README says so.
- [**Cross-organization reads in the console.**] → Confined to `OrganizationDirectory` and a staff-grants reader on the arch allow-list. Both return only console-safe fields, and both are covered by an isolation test that asserts no member names leak.

## Migration Plan

1. **Migrations:**
   - add `users.platform_role` (nullable);
   - add `organizations.status_changed_at` and `status_changed_by` (nullable);
   - create `support_grants`.
   All are additive; rollback drops them.
2. **Deploy.** No existing user gains anything: every `platform_role` is null.
3. **Grant roles.** An operator runs `lms:platform-staff <mobile> administrator` for each platform administrator. Each must then enroll two-factor authentication on first console visit.
4. **Demo environments.** Re-run `db:seed` so the demo persona moves to the platform role.
5. **Rollback.** Remove the routes and roll back the migrations. Audit entries already written keep their `support_grant_id` values, which simply point at nothing. That is acceptable for an append-only log, and `lms:audit:verify` still passes because the hash covers the stored value, not a join.

## Open Questions

- Whether owners should also see support requests on their dashboard, not only in settings and notifications. This is a presentation choice that can be added without changing the specs.

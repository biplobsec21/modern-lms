# Design

## Context

- **What the starter kit gives us.** The app runs on the starter kit's Teams variant:
  - tables `teams` (with `is_personal`), `team_members` (with `role`) and `team_invitations` (email-based);
  - `users.current_team_id`;
  - the `HasTeams` trait on `User`;
  - `EnsureTeamMembership`, which aborts with 403;
  - `SetTeamUrlDefaults`.
- **Routes:** organization pages sit under `{current_team}` (dashboard, users). Team management sits under `/settings/teams/{team}`, where it covers create, rename, delete, switch, leave, members and invitations.
- **Slugs** are regenerated when a team is renamed (`Team::boot`).
- **Ids:** users are routed by numeric id, and page props carry numeric team and user ids.
- **Roles** are only owner, admin and member (`TeamRole`, `TeamPermission`); 1.5 replaces them.
- **No organization-owned business data exists yet.** The tenant-owned tables after this change are `organization_memberships`, `invitations` and `branches`, so this is the cheapest moment to set the pattern.
- **Database:** MariaDB 11.4 locally, MySQL 8.4 in the spec. Both support composite unique keys and composite foreign keys referencing them.
- **Not available:** Redis is not running locally, and `league/flysystem-path-prefixing` is not installed.
- **Requirements:** see specs/organizations and specs/tenant-isolation. The motivation is in proposal.md.

## Goals / Non-Goals

**Goals:**
- One small kernel that every later module uses without extra thought: add the trait, put the route under the organization prefix, implement the job contract.
- Make mistakes fail loudly. That means:
  - no organization selected → an exception;
  - a new route or table → the isolation suite demands a fixture or an allow-list entry;
  - a scope bypass → an architecture test failure.
- Finish the rename completely, with no `team` left in the code, page props, routes or user-facing strings, so later changes never have two vocabularies.

**Non-Goals:**
- Database-per-tenant, PostgreSQL row-level security, or a tenancy package.
- Membership suspension screens, invitation by mobile, or role scopes on branches (1.4 and 1.5). This change adds only the `status` column and enforces it.
- A scoped storage disk and real file handling (1.8). This change only fixes the path convention.
- Redis, Horizon and queue topology (1.10). The job contract works on the current `database` queue.

## Decisions

### 1. Rewrite the teams migrations instead of adding rename migrations
Nothing is deployed and the only data is seed data, so `2026_01_27_000001_create_teams_table.php` is replaced by migrations that create `organizations`, `organization_memberships`, `invitations` and `branches`, and the `current_team_id` migration becomes `current_organization_id`. Locally, run `migrate:fresh --seed`. *Alternative:* `Schema::rename` migrations. Rejected because they would leave `teams` names in migration history and down-paths for no benefit before the first deployment.

### 2. Schema
- **`organizations`:**
  - `id`, `public_id` (ULID, unique), `name`, `slug` (unique, immutable), `status` (`active|suspended|archived`, check constraint, default `active`);
  - `timezone` (default from `config('lms.default_timezone')`, `Asia/Dhaka`), `locale` (default `config('app.locale')`);
  - timestamps and soft deletes.
  - The organization is the tenant root, so it carries no `organization_id`.
- **`organization_memberships`:** `id`, `organization_id`, `user_id`, `role`, `status` (`active|suspended`, check constraint), timestamps. Keys and indexes:
  - unique `(organization_id, id)`;
  - unique `(organization_id, user_id)`;
  - index `(user_id, status)` for the switcher and the landing page.
- **`invitations`:** the same columns as `team_invitations`, with `organization_id`, plus unique `(organization_id, id)`. The index on `(organization_id, email)` leads with the organization.
- **`branches`:** `id`, `public_id`, `organization_id`, `name`, `code`, `status` (`active|archived`), timestamps. Keys: unique `(organization_id, id)` and unique `(organization_id, code)`.
- **`users`** gains `public_id` (ULID, unique). `current_organization_id` is nullable and means "organization last used". It is a landing hint only and is never trusted for access.
- **Composite keys:** a `Blueprint` macro, `foreignForOrganization('branch_id', 'branches')`, adds the column and the composite foreign key `(organization_id, branch_id) → branches(organization_id, id)`. No child table needs it yet. A schema test creates a throw-away table with it and proves the database rejects a cross-organization reference. That gives 1.4 and 1.5 a tested helper.
- `organization_id` on tenant tables references `organizations.id` with `restrictOnDelete`. Organizations are archived, never hard-deleted (ORG-08).

### 3. Kernel parts (`app/Support/Tenancy`)
- **`CurrentOrganization`** is a scoped singleton holding the active `Organization`. It has three methods:
  - `set()` also writes the organization's id to Laravel `Context` (as `organization_id`) for logs;
  - `get()` throws `NoOrganizationSelected` when the context is empty;
  - `clear()`.

  A scoped binding resets for every request and every queued job, which covers TEN-09 and TEN-07 resetting with no manual cleanup.
- **`ResolveOrganization`** (route middleware, replaces `EnsureTeamMembership`). In order:
  - read the `{organization}` slug and load the organization without any scope;
  - load the user's **active** membership with a fresh query, never from the session, which meets TEN-09;
  - answer `404` when the organization or the active membership is missing;
  - render the "organization not available" page with status `403` when the organization is not active, but only for members;
  - otherwise `set()` the context, store the organization id in the session, update `current_organization_id` when it changed, and set the URL default `organization`.

  The middleware is placed **before `SubstituteBindings`** with `$middleware->prependToPriorityList(SubstituteBindings::class, ResolveOrganization::class)`, so child models bound from the route are already filtered by the scope. A foreign identifier then fails binding and returns 404, which meets TEN-05 for route-model binding. A minimum role is still accepted as a middleware parameter until 1.5 replaces it with permissions.
- **`BelongsToOrganization`** (model trait) does four things:
  - adds the global scope `OrganizationScope`, which constrains `organization_id` to `CurrentOrganization::get()` and so throws when no organization is selected;
  - fills `organization_id` on `creating`;
  - throws `OrganizationMismatch` on `saving` or `deleting` when the model's `organization_id` differs from the current one;
  - provides the `organization()` relation.
- **Cross-organization access** goes through one static, `Tenancy::acrossOrganizations(fn () => …)`, which removes `OrganizationScope` inside the closure. Using `withoutGlobalScope(OrganizationScope::class)`, `withoutGlobalScopes()` or `acrossOrganizations` is allowed only in classes on `TENANCY_BYPASS_ALLOWED` in the architecture tests. Initially that list holds:
  - `UserOrganizations`, which lists a user's active memberships for the switcher and landing;
  - `InvitationCodes`, which finds an invitation by code or invited email before an organization is chosen, and deletes expired invitations daily;
  - the demo seeder;
  - the test factory concern `CreatesAcrossOrganizations`.

  `ResolveOrganization` needs no bypass: organizations and memberships are read through `activeMembershipIn()`, which selects the organization first. Operator provisioning (`CreateOrganization`) runs inside the new organization with `runAs()`.
- **`OrganizationScopedJob`** (interface) and **`RunsWithOrganization`** (trait):
  - The trait captures `organizationId` from `CurrentOrganization` when the job is constructed. A job without an organization fails at construction.
  - It also adds the job middleware `RestoreOrganizationContext`. That middleware loads the organization by id without a scope, `set()`s it, runs the job, and `clear()`s it in `finally`.
  - A job carrying no `organizationId` throws before `handle()` runs.
  - Jobs that are truly global, such as `SendOtpSms`, implement the marker `RunsWithoutOrganization`.
  - An architecture test requires every class in `App\Jobs` to implement exactly one of the two.
- **`OrganizationKeys`**: `cache($name)`, `lock($name)` and `rateLimit($name)` return `org:{public_id}:{name}`. `storagePath($folder, $extension)` returns `organizations/{public_id}/{folder}/{ulid}.{extension}`, so file names are always generated. The real disk arrives in 1.8.
- **`OrganizationRules`**: `exists($table, $column = 'public_id')` and `unique($table, $column)` return `Rule::exists` and `Rule::unique` already constrained to the current `organization_id`. A test scans `app/` for `Rule::exists(` and `Rule::unique(`, for string rules `exists:` and `unique:`, and for `DB::table(`. It fails when any of these names a tenant table outside `OrganizationRules`. Tenant tables are those with an `organization_id` column, read from the schema.

*Alternative considered:* `spatie/laravel-multitenancy` 4.x. Rejected, as TEN-03 records: its tenant finder and switch tasks fit, but it does not fail closed for a missing tenant, and we would still write the trait, the job contract and the tests. The kernel is about six small classes.

### 4. Public identifiers and route keys
- A `HasPublicId` trait fills a ULID on `creating`, and models opt in to routing by it. Users route by `public_id` (`users/{user:public_id}`), and so do branches when they get pages.
- Organizations route by `slug`.
- The users area binds `{user}` inside the organization group by joining through the active organization's memberships, using a custom `resolveRouteBindingQuery` scoped by `CurrentOrganization`. A user who is not a member of the current organization is therefore "not found".
- Page props expose `publicId`, `slug` and names, never `id`. The `UserTeam` and `TeamPermissions` DTOs become `UserOrganization` and `OrganizationPermissions` without `id`.

### 5. Slugs
- `OrganizationSlugs` (Domain) derives a slug from the name with `Str::slug`. When the slug is taken or reserved, it adds `-2`, `-3` and so on.
- The reserved list is `config('tenancy.reserved_slugs')` (settings, login, logout, register, password, forgot-password, reset-password, set-password, two-factor, user, users, invitations, verify, api, admin, platform, up, storage, build, dashboard, organizations, `.well-known`) plus the first path segment of every registered route, so new top-level routes are reserved automatically.
- The slug is set once in the creating action. `Organization` has no rename hook, and an `updating` guard throws when `slug` is dirty.

### 6. Routes and pages after the rename
- All organization pages go under `Route::prefix('{organization}')->middleware(['auth', ResolveOrganization::class])`: dashboard, users, and `settings/organization`. The settings route has `edit` and `update` (name), members (`update` role, `destroy`) and invitations (`store`, `destroy`).
- **Removed routes:** `teams.index`, `teams.store`, `teams.destroy`, `teams.switch` and `teams.leave`. Leaving is replaced by administrator suspension in 1.4, because rule 27 forbids deleting membership history.
- Member removal still deletes the membership row until 1.4 replaces it with suspension. That is safe today because no learning records exist.
- **Switcher:** a list of links to `/{slug}/dashboard`. Navigating resolves and records the organization, so no POST switch endpoint is needed.
- **Landing:** `RedirectsToCurrentOrganization` uses `UserOrganizations::landingFor($user)`, which picks the last active organization, then the first active one by name, then `/no-organization`. `/no-organization` is a new authenticated page outside the prefix.
- **Shared Inertia props:** `currentOrganization` comes from `CurrentOrganization` when a request is inside the prefix. Outside it (for example `/settings/profile`), it comes from the session id, and only after `UserOrganizations` re-checks the membership. `organizations` lists the user's active memberships.
- **Frontend renames:**
  - `features/teams` → `features/organizations`; `pages/teams/*` → `pages/organizations/settings.tsx`;
  - `team-switcher` → `organization-switcher`, `use-team-slug` → `use-organization-slug`, `types/teams.ts` → `types/organizations.ts`;
  - after the PHP route names change, run `wayfinder:generate --with-form`.
  - Strings change from "Team" to "Organization", with Bengali translations added through the existing merge script.

### 7. Isolation suite (`tests/Feature/Tenancy`, Pest group `isolation`)
- **Fixture:** a `twoOrganizations()` helper. It returns organizations A and B, an owner, admin and member in each, a branch in each, and a user who belongs to both.
- **Route sweep:** for every route whose URI starts with `{organization}`, and for each of its methods, the test fills parameters from a `ROUTE_PARAMETER_FIXTURES` map (parameter name → a closure returning organization A's value). It then asserts two things:
  - an admin of B requesting A's slug gets 404;
  - an admin of B requesting B's slug with A's child identifiers gets 404, or 422 for body fields.

  A parameter with no entry in the map fails the test and names the route. A guest gets a redirect to login.
- **Props:** an admin of B visits every GET page in B. The serialized Inertia props must not contain A's slug, public ids or name, nor any key named `id` holding an integer for a tenant model.
- **Schema:** every table either has `organization_id` or is in `GLOBAL_TABLES`. The initial global tables are:
  - users, organizations, password_reset_tokens, sessions;
  - cache, cache_locks, jobs, job_batches, failed_jobs;
  - passkeys, otp_challenges, migrations.

  Every tenant table must have a unique key `(organization_id, id)`. Every model whose table has `organization_id` must use `BelongsToOrganization`.
- **Architecture:** checks on scope-bypass calls and the jobs contract (see decision 3), and that `CurrentOrganization` is used only from Support, Http and Jobs code, the service provider, and two listed model methods (`Organization::addMember()`, `HasOrganizations::activeMembershipIn()`) that select an organization for a single write or read they own.
- **Jobs:** a scoped job dispatched in A is run with an empty context and reads only A's data. Two jobs in sequence do not leak context. A job with no organization fails.
- **Fail closed:** querying a tenant model with no context throws, and saving a row of A while B is current throws.
- **CI:** a new step, "Tenant isolation suite (release gate)", runs `php artisan test --group=isolation` before the full test run. The README notes that the branch protection rule should mark the workflow as required. Branch protection is a GitHub setting this repository cannot set itself.

### 8. Demo data
The seeder adds "Demo Skills Institute" (`demo-skills-institute`). The training manager persona (01300000004) is `admin` in Demo Training Center and `member` in Demo Skills Institute. `config/demo.php` gains a second organization entry and an `also_member_of` key for that persona, and the README lists the persona as the cross-organization demo.

## Risks / Trade-offs

- [A global scope that throws breaks code paths that legitimately run without a request: console commands, seeders, tinker.] → They use `Tenancy::acrossOrganizations()` or set the context explicitly. The allow-list makes every bypass visible in review.
- [Middleware order: if `SubstituteBindings` ran first, child bindings would execute with no context and throw instead of returning 404.] → A priority-list entry plus a sweep test asserting 404 (not 500) for foreign identifiers.
- [`Rule::unique` and `exists` scanning is text-based and can miss dynamic table names.] → The rules go through `OrganizationRules` by convention. The scan is a safety net, and the 422 cases in the route sweep cover the forms that exist.
- [Rewriting migrations invalidates existing local databases.] → `migrate:fresh --seed` is documented in the task list and README. No deployed environment exists yet.
- [The rename is large (about 140 files) and touches every page.] → It is done in one step with mechanical renames first, then behaviour changes. The existing team, user and auth tests are renamed and must stay green before the kernel work starts.
- [Removing self-service organization creation and "leave" removes features the starter kit had.] → This is intended: ORG-01 and the owner's rule that administrators manage accounts. 1.4 and 1.9 add the replacement flows.

## Migration Plan

1. Merge this change, then run `herd php artisan migrate:fresh --seed` locally with `DEMO_MODE=true`.
2. Run `herd php artisan wayfinder:generate --with-form` and `npm run build`.
3. Rollback before the first deployment means reverting the commit and running `migrate:fresh` again. No data migration is needed.

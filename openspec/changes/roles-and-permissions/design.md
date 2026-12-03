# Design: roles and permissions

## Context

Today every permission check goes through `HasOrganizations::hasOrganizationPermission()`. That method reads `organization_memberships.role`, a cast to the `OrganizationRole` enum (owner, admin, member), whose `permissions()` method is a `match`.

- `App\Domain\Users\RoleAssignment` holds the hierarchy rules, based on role levels.
- `OrganizationPolicy` and `UserPolicy` wrap those checks.
- Inertia receives `OrganizationPermissions`, a data object of five booleans.
- Invitations store a role string.
- The audit trail records `member.role_changed`.

The owner chose spatie/laravel-permission over a custom model (see `proposal.md`). Version 8.5 is installed. Relevant facts from its source:

- **Teams:** with teams on, `roles`, `model_has_roles` and `model_has_permissions` carry a team column. A role whose team is `null` is global: it can be assigned in any team and is unique by name.
- **Role filtering:** `HasRoles::roles()` filters the pivot by `getPermissionsTeamId()`, and roles by "global or this team".
- **Team resolver:** `getPermissionsTeamId()` asks a team resolver. `PermissionRegistrar` creates it with `new` once per process and keeps it.
- **Implicit team on create:** `Role::create()` without a team key takes the current team id.
- **Gate:** `register_permission_check_method` adds a `Gate::before` so that `$user->can('key')` checks package permissions.
- **Cache:** all roles and permissions are cached under one key and cleared by the package's own write methods.

Constraints from earlier changes:

- Organization-owned tables use `BelongsToOrganization`, whose fail-closed scope hides rows of other organizations and rows without one.
- The isolation suite requires every table with `organization_id` to have a unique `(organization_id, id)` key and a model using that trait.
- URLs and props use `public_id`.
- Every writing Action records an audit entry.

## Goals / Non-Goals

**Goals:**
- The package stores roles, permissions and assignments. Our code decides who may change them and audits every change.
- One place answers "may this person do this in this organization". It checks membership first, which the package knows nothing about.
- The package's notion of the current team can never differ from the tenancy kernel's current organization.

**Non-Goals:**
- Direct permissions on users (`givePermissionTo` on a user). Permissions come only through roles.
- Wildcard permissions, Blade directives and the package's route middleware. The app uses Inertia and policies.
- Scopes, dates and locks. They are out of scope in the proposal.

## Decisions

### 1. Package configuration
`config/permission.php`:

| Key | Value | Why |
|---|---|---|
| `teams` | `true` | A role assignment belongs to one organization. |
| `column_names.team_foreign_key` | `organization_id` | Same name as every other tenant column. |
| `team_resolver` | `App\Support\Access\CurrentOrganizationTeamResolver` | See decision 2. |
| `models.role` | `App\Models\Role` | Adds `public_id` and our helpers. |
| `register_permission_check_method` | `false` | `$user->can('user:create')` would skip the membership check (ROL-08). All checks go through policies, which call `Access`. |
| `enable_wildcard_permission` | `false` (default) | ROL-07: no wildcards. |
| `events_enabled` | `false` (default) | Actions record audit entries themselves, inside their transaction. |

The published migration is renamed to `2026_12_03_000300_create_permission_tables.php` and adjusted:

- `roles` gains `public_id` (ULID, unique) and a unique `(organization_id, id)` key, to satisfy the isolation rule.
- `roles.organization_id` and the pivot `organization_id` columns get foreign keys to `organizations` with cascade on delete.
- The `model_id` columns get foreign keys to `users`.

### 2. The package's team is always the current organization
`CurrentOrganizationTeamResolver` implements `PermissionsTeamResolver`.

- **`getPermissionsTeamId()`** returns `app(CurrentOrganization::class)->getOrNull()?->id`. It is resolved on every call, because the resolver outlives requests while `CurrentOrganization` is scoped to one request or job.
- **`setPermissionsTeamId(null)`** does nothing (the package's Octane hook calls it).
- **`setPermissionsTeamId()` with any other value** throws a `LogicException` telling the caller to use `CurrentOrganization::runAs()`.

So there is no second, session-based "current team" to forget. Queued jobs and console commands get the right organization through the tenancy kernel's existing `runAs` / job middleware. With no current organization, the package sees only global rows and no assignments, so checks fail closed.

*Alternative:* the package's default resolver plus a middleware calling `setPermissionsTeamId()`. It was rejected because it holds global state that must be set by hand in every job, command and cross-organization page.

### 3. Global templates, organization-owned custom roles
- `App\Enums\SystemRole` (14 cases, value = role name such as `owner`) defines `label()` and `permissions()`. `permissions()` is derived from `Permission::heldBy()`.
- `SyncPermissions` (in `App\Support\Access`) creates any missing `permissions` rows from `App\Enums\Permission`. It also creates each template as a global role (`organization_id = null`) and `syncPermissions()` it to the code definition. It is idempotent and runs:
  - from a migration;
  - from `lms:sync-permissions`, which deploys run;
  - in the test bootstrap.
- Custom roles are `roles` rows with `organization_id` set and a free name. Their `role_has_permissions` rows are managed by our Actions.
- A permission row whose key is no longer in the enum is deleted by the sync (cascading its role links), and the sync reports it.

`App\Models\Role` extends the package model. It deliberately does **not** use `BelongsToOrganization`, because the trait's fail-closed scope would hide the global templates from the package's own queries. Instead it adds:

- `scopeAvailableIn(Organization)`: rows that are global or belong to that organization;
- `isSystem()` and `systemRole()`;
- `public_id` generation.

Every lookup by public id from a request goes through `availableIn($current)`, so another organization's role answers "not found".

`config/tenancy.php` gains `package_tables` (`roles`, `model_has_roles`, `model_has_permissions`), each with a reason. `permissions` and `role_has_permissions` go in `global_tables`. `SchemaIsolationTest` accepts a package table without the trait and, for the two pivot tables that have no `id`, without the `(organization_id, id)` key. It asserts the list matches the tables that exist.

*Alternative:* one copy of each template per organization. It was rejected because templates would drift and the package already supports global roles.

### 4. One access service
`App\Support\Access\Access` is registered with `app()->scoped()`. Its main methods:

- `allows(User, Permission, Organization): bool`
- `permissionsIn(User, Organization): list<Permission>`
- `allowsKey(User, string, Organization): bool`, which reports an unknown key and returns false.

`allows()` checks in order (ROL-08):

1. `activeMembershipIn($organization)`; none means deny.
2. Inside `CurrentOrganization::runAs($organization)`: `$user->unsetRelation('roles')`, then `$user->hasPermissionTo($permission)`. Unsetting the relation is required by the package whenever the team may differ from the one already loaded.

Results are memoised per (user id, organization id) for the request. A fresh `Access` per request means changes apply on the next request (ROL-09).

Policies are the only callers outside page data:

- `OrganizationPolicy` and `UserPolicy` keep their method names and call `Access`.
- New `RolePolicy` methods: `viewAny`, `create`, `update`, `delete`, `viewMatrix`.
- `UserPolicy` gains `manageRoles`.
- Every `UserPolicy` method that targets a user returns false when the target is the actor (ROL-13). `HasOrganizations::hasOrganizationPermission()` and `organizationRole()` are removed.
- `HasOrganizations::ownsOrganization()` now checks for the `owner` role through `Access`.

### 5. Grant rules are domain classes
`App\Domain\Access\GrantRules` replaces `App\Domain\Users\RoleAssignment`:

- `assertCanGrant(actorPermissions, role)`: every permission of the role must be in the actor's set.
- `assertCanGrantOwner(actorIsOwner)`: only an owner grants the owner role.
- `assertCanEdit(actorPermissions, currentSet, newSet)`: permissions being added must all be held; existing ones may stay.
- `assertCustom(role)`: a template cannot be edited or deleted.
- `assertNotSelf(actorId, targetId)`.

They take plain values (permission lists, ids), so they are unit-testable without the database. Actions gather the values through `Access` and call them. The exceptions are `PermissionNotHeld`, `OwnerRoleRestricted`, `SystemRoleReadOnly`, `CannotActOnSelf`, `RoleStillHeld` and `OwnerRequired`.

### 6. Owner continuity under concurrency
`RevokeRole` (owner role) and `RemoveMember` run inside a transaction and work like this:

1. `SELECT … FOR UPDATE` the organization's `model_has_roles` rows for the owner role.
2. Refuse when the target is the only holder.

Locking all owner rows serialises two owners revoking each other at the same time.

### 7. Assignments, membership and invitations
- Granting is `$user->assignRole($role)` inside `runAs($organization)`, and revoking is `removeRole`. Both happen in our Actions only.
- `RemoveMember` removes all of the member's roles in that organization before deleting the membership.
- Suspension leaves roles in place; the membership check denies.
- `invitations.role` becomes `role_id` (a foreign key to `roles`). `CreateInvitation` validates that the role is `availableIn` the organization and applies `GrantRules`. `AcceptInvitation` assigns it.
- `CreateUser` takes a role public id instead of an `OrganizationRole`.

### 8. Page data and frontend
`HandleInertiaRequests` shares `permissions`, the keys from `Access::permissionsIn` for the current organization. It is used only to show navigation and controls. `OrganizationPermissions` is removed, and pages that need a per-record answer (such as "can manage this user's roles", false for yourself) send a `can` prop.

Role options are sent as `{id: public_id, name, system: bool, permissions: string[]}`. System role names and permission labels are translated from en and bn keys; custom names are shown as entered.

`resources/js/features/access/` holds:

- `permission-checklist` (grouped, with separate permissions marked);
- `role-form`, `roles-table` and `permission-matrix`;
- `member-roles-card` (grant with a select, revoke per role).

Pieces that the users and organizations features also need live in the shared folders, because a feature never imports from another feature (`docs/frontend-conventions.md`, rule 2): `components/form/role-select.tsx` (replaces the user and organization role selects), `components/data/role-badges.tsx`, `hooks/use-permission.ts` and `types/roles.ts`.

`role-label.ts` is removed.

Pages:

- `organizations/roles/index`, `create` (accepts `?from=<role>` to clone) and `edit`;
- `organizations/roles/matrix`.

Routes, under `/{organization}/settings/`:

| Method | Path | Purpose |
|---|---|---|
| GET | `roles` | List roles |
| GET | `roles/create` | New custom role form |
| POST | `roles` | Create a custom role |
| GET | `roles/{role}/edit` | Edit form |
| PUT | `roles/{role}` | Save a custom role |
| DELETE | `roles/{role}` | Delete a custom role |
| GET | `roles/matrix` | Permission matrix |

Users get two more:

| Method | Path | Purpose |
|---|---|---|
| POST | `users/{user}/roles` | Grant a role |
| DELETE | `users/{user}/roles/{role}` | Revoke a role |

`{role}` is the role's public id, resolved through `availableIn`.

### 9. Audit
A new `AuditActionGroup::Access` holds:

- `role.created`, `role.updated` and `role.deleted`, with changes covering name and the sorted permission keys;
- `member.role_granted` and `member.role_revoked`, with the role's public id and name in changes and the member as subject.

`member.role_changed` stays as an enum case so that old entries display. It is no longer recorded or offered as a filter; an architecture assertion checks that no Action uses it.

### 10. Tests
- `tests/Feature/Access/MatrixTest.php` uses a Pest dataset over `SystemRole::cases() × Permission::cases()`. For each case it grants a fresh member the template, then asserts `Access::allows()` equals `in_array($role, $permission->heldBy())`.
- The staff-and-learner case: an administrator who is also a learner is refused every user-administration action on their own record.
- `SyncPermissions` runs once per test run, from the `Pest.php` bootstrap after migration.
- Because the package caches roles and permissions, the cache store is `array` in tests and `forgetCachedPermissions()` runs after the sync.
- Test helpers:
  - `grantRole($user, $organization, SystemRole|Role)`;
  - `UserFactory::inOrganization(?Organization, SystemRole $role = SystemRole::Learner)`, which replaces the `OrganizationRole` arguments in about 25 files.
- The isolation suite gains:
  - opening, editing or granting another organization's custom role: not found;
  - a role granted in organization A gives nothing in organization B;
  - with no current organization, the package sees no assignments.

## Risks / Trade-offs

- [No composite foreign key ties a role assignment's organization to the role's organization, so a custom role of A could in principle be attached in B] → Every grant resolves the role through `availableIn($organization)`. An isolation test tries the cross-organization grant. A database check is not possible because the templates are shared.
- [The package caches roles and permissions in one cache key; a stale cache after a direct SQL change would grant old permissions] → All writes go through package methods, which clear the cache. `lms:sync-permissions` clears it too. The runbook note says never to edit these tables by hand.
- [The `roles` relation memoised on a user model can carry another organization's roles] → `Access` always unsets it before checking. An architecture rule allows `hasPermissionTo`, `hasRole`, `assignRole` and `removeRole` only in `App\Support\Access` and `App\Actions`.
- [Spec requirements are deferred: scopes, dates, locks, scope declarations] → Listed as out of scope in the proposal. The requirement IDs stay open in the delivery plan.
- [The test changes touch many files] → Convert the helpers first, then one test folder at a time, running only that folder.
- [The demo platform administrator holds an organization role, against ROL-12] → Recorded as temporary in the demo-accounts spec, until 1.9.

## Migration Plan

1. `000300_create_permission_tables`: the package tables, with the adjustments in decision 1.
2. `000310_move_roles_to_permission_tables`:
   1. Run `SyncPermissions`.
   2. For each membership, assign the mapped template in that organization: owner → owner, admin → administrator, member → learner.
   3. Map invitation roles to `role_id` the same way.
   4. Drop `organization_memberships.role` and `invitations.role`.
   5. In `down()`: restore the columns. Owner maps back to owner, administrator to admin, and any other role to member. Then remove all assignments.
3. Re-run the demo seeder locally.
4. Add `lms:sync-permissions` to the deploy steps in the README.

No production data exists yet.

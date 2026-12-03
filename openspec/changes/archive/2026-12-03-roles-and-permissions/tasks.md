# Tasks

## 1. Package and catalogue

- [x] 1.1 Install `spatie/laravel-permission` ^8.5, publish its config and migration, and set the configuration from design decision 1. Rename and adjust the migration: `public_id` on `roles`, a unique `(organization_id, id)` key, foreign keys to `organizations` and `users`. Verify with `migrate:fresh` on `dev_lms` and `test_lms`.
- [x] 1.2 Add `App\Enums\Permission` (13 keys, with exhaustive `group()`, `isSeparate()`, `heldBy()` and `label()`), `PermissionGroup` and `SystemRole` (14 templates, `label()`, `permissions()` derived from `heldBy()`), with labels in `lang/en.json` and `lang/bn.json`. Verify with unit tests in `tests/Unit/Access`:
  - keys are unique;
  - owner holds every permission, administrator holds every permission except `role:manage`, and learner holds none;
  - no key contains `*` or `platform`;
  - every label exists in `en.json`.

  The existing language parity test must also pass.
- [x] 1.3 Add `App\Models\Role` (public id, `availableIn`, `isSystem`, `systemRole`), the `CurrentOrganizationTeamResolver`, `SyncPermissions` and `lms:sync-permissions`. Add `package_tables` to `config/tenancy.php` and the matching rule to `SchemaIsolationTest`. Verify with tests:
  - the sync creates the 14 global roles with their permissions, and running it twice changes nothing;
  - a removed enum key's permission row is deleted;
  - the resolver returns the current organization's id inside `runAs`, null outside, and refuses a non-null `set`;
  - `--group=isolation` passes.

## 2. Access service and rules

- [x] 2.1 Add `App\Support\Access\Access`, registered with `app()->scoped()`, as in design decision 4. Verify with `tests/Feature/Access/AccessTest.php`:
  - a suspended membership with a role is denied;
  - a role in organization A grants nothing in B;
  - several roles combine;
  - a revoked role is gone on a fresh instance;
  - an unknown key is false and reported;
  - a user whose loaded `roles` relation came from another organization is still checked correctly.
- [x] 2.2 Add `App\Domain\Access\GrantRules` and its exceptions, and remove `App\Domain\Users\RoleAssignment` and its unit test. Verify with unit tests for each rule, including `role:manage` not being implied and owner-only grants of the owner role.
- [x] 2.3 Point `OrganizationPolicy` and `UserPolicy` at `Access`, add the self rule, add `RolePolicy` and `UserPolicy::manageRoles`, and remove `hasOrganizationPermission()` and `organizationRole()` from `HasOrganizations`. Add an architecture rule that `hasPermissionTo`, `hasRole`, `assignRole`, `removeRole`, `givePermissionTo` and `syncPermissions` are used only in `App\Support\Access` and `App\Actions`. Verify with `tests/Arch` and the policy tests from group 3.

## 3. Existing features on package roles

- [x] 3.1 Add the data migration `000310_move_roles_to_permission_tables` (design, Migration Plan), and drop the `role` casts and columns from `Membership` and `Invitation`. Verify with a migration test that seeds the old shape, migrates up and down, and checks the mapped roles and restored columns.
- [x] 3.2 Add test helpers (`grantRole`, `UserFactory::inOrganization(..., SystemRole)`) and run `SyncPermissions` in the test bootstrap. Convert `tests/Feature/Tenancy/Support.php`, `tests/Feature/Users/Support.php` and `organizationWithStaff()`. Verify by running `tests/Feature/Tenancy` and `--group=isolation`.
- [x] 3.3 Move `CreateOrganization`, `CreateOrganizationOwner`, `lms:create-admin` and `RemoveMember` to package roles. Removing a member removes their roles, and the last owner cannot be removed. Verify with `tests/Feature/Organizations` and `CreateAdminCommandTest`, plus a new last-owner test.
- [x] 3.4 Move invitations to `role_id`: creating one checks `availableIn` and `GrantRules`, and accepting one assigns the role. Verify with `InvitationTest`, plus new tests:
  - inviting with a role holding a permission you lack is refused;
  - inviting with another organization's role is not found;
  - accepting gives the role.
- [x] 3.5 Change `CreateUser`, its request and its data object to take a role public id. Verify with `tests/Feature/Users/CreateUser*Test.php`, including role-beyond-permissions and another organization's role (not found).
- [x] 3.6 Apply the self rule in user administration (open in admin, reset password, correct mobile). Verify with denied tests in `ManageUserHttpTest` and the staff-and-learner case.
- [x] 3.7 Move the audit page and export to `audit:view` and `audit:export`. Verify with `AuditPageTest`, extended with an "Auditor" custom role that can view, and a view-only person whose export is refused.
- [x] 3.8 Update `DemoUserSeeder` and the `config/demo.php` personas to template names. The training manager is a teacher in the second organization. Verify with `DemoUserSeederTest`, including that seeding twice creates no duplicate role grants.

## 4. Role management

- [x] 4.1 Add the Actions `CreateRole`, `UpdateRole`, `DeleteRole`, `GrantRole` and `RevokeRole`. Each runs in a transaction, applies `GrantRules` and records its audit action (new group `access`, design decision 9). `RevokeRole` and `RemoveMember` lock the owner rows. Remove `ChangeUserRole` and stop recording `member.role_changed`. Verify with feature tests per Action:
  - success and the audit entry with before and after values;
  - refusal for a missing permission, adding a permission you lack, editing a template, deleting a held role, a duplicate or system name, revoking the last owner, a non-owner granting owner, and acting on yourself.

  Also verify that the architecture test still sees every writing Action using `AuditLog`.
- [x] 4.2 Add form requests and thin controllers for the routes in design decision 8 and regenerate Wayfinder. Verify with HTTP tests for each route: allowed, 403 without the permission, and not found for another organization's role. Add the cross-organization cases to `--group=isolation`.
- [x] 4.3 Share `permissions` from `HandleInertiaRequests` and remove `OrganizationPermissions`. Verify with a test that an administrator's props list the expected keys and a learner's list is empty.

## 5. Frontend

- [x] 5.1 Add `usePermission()`, replace `role-label.ts` and the old role selects with the shared `components/form/role-select`, and show navigation entries ("Roles", "Audit log") by permission. Verify with `npm run types:check` and the HTTP tests from 4.3.
- [x] 5.2 Build the `features/access` components (`permission-checklist`, `role-form`, `roles-table`, `permission-matrix`, `member-roles-card`). All fields go through `components/form/field.tsx`, in the compact style. Verify with `npm run check`.
- [x] 5.3 Add the pages `organizations/roles/index`, `create`, `edit` and `matrix`, the roles card on `users/edit`, and the role select on `users/create` and the invite modal. Verify with `npm run types:check`, `npm run build` and the Inertia component assertions in the HTTP tests.

## 6. Matrix tests, docs and checks

- [x] 6.1 Add `tests/Feature/Access/MatrixTest.php`, generated from `SystemRole × Permission`, plus the staff-and-learner case. Verify that it passes, and that a dummy permission case without a `heldBy()` arm makes it fail with the case name (checked once locally, then reverted).
- [x] 6.2 Update the documentation:
  - `docs/architecture.md`: an "Access control" section covering the package and its configuration, the resolver, templates and sync, `Access`, `GrantRules`, adding a permission, and the deferred scopes; the checklist gets "declare the permission and its holders".
  - README: the demo table says what each persona can do today, and `lms:sync-permissions` is listed in the deploy steps.

  Verify that the documented commands run.
- [x] 6.3 Run Pint, Larastan, `npm run check`, `npm run types:check`, `npm run build`, the touched test folders (`tests/Feature/Access`, `Audit`, `Organizations`, `Users`, `Tenancy`, `Demo`, `Auth`, `tests/Unit`, `tests/Arch`), `--group=isolation` and `openspec validate roles-and-permissions --strict`. Then check against the running app:
  - the owner creates an "Auditor" custom role and grants it to the teacher persona, who can then open the audit log;
  - the administrator cannot add `role:manage` to a role;
  - revoking the auditor role refuses the teacher's next request;
  - the audit log shows the role entries;
  - `lms:audit:verify` reports all chains intact.

## Workflow follow-up

- Archive the change after review, syncing the `access-control` spec and the four modified specs.

# Proposal: roles and permissions

## Why

Phase 1 sub-task 1.5 needs the access model that every later feature checks against (ROL-01..13, business rule 13, TST-03). Today each membership carries one of three hard-coded roles (owner, admin, member), the permissions of each are a `match` in `OrganizationRole`, and "member" grants nothing. That cannot express:

- the roles the specification names (training manager, teacher, assessor, guardian, observer and others);
- an organization's own roles;
- the "authorized auditor" that the audit trail is waiting for (AUD-04).

The owner chose to build this on **spatie/laravel-permission** (v8), the widely used Laravel package, rather than a custom model. The package keeps roles and permissions per organization through its "teams" feature. It has no scopes below the team and no dated assignments, so this change delivers organization-wide roles. Branch and narrower scopes, start and end dates, and permission locks are deferred (see Out of scope).

## What Changes

- **Package:** add `spatie/laravel-permission` v8, with teams enabled and the team key named `organization_id`. A team resolver reads the current organization from the tenancy kernel, so the package never uses session state to pick an organization. Its own `$user->can()` check is switched off; every decision goes through our policies.
- **Permission catalogue (ROL-01, ROL-07):** a fixed, code-defined enum of organization permissions, synchronised into the package's `permissions` table. Each has a key, a group, a label and a "separate" flag (the ROL-07 list, starting with "manage roles"). There is no wildcard permission and no platform permission. Later phases add their own.
- **System role templates (ROL-02):**
  - The roles of spec sections 4.1 and 4.3 that sign in to an organization become global roles, assignable in every organization: owner, administrator, training manager, teacher, assistant/assessor, learner, guardian, internal verifier, external verifier, workplace supervisor, employer contact, observer, applicant and invigilator.
  - Their permissions are defined in code and synchronised on deploy, and organizations cannot edit or delete them.
  - Most hold few or no permissions until their features exist.
- **Custom roles (ROL-03, ROL-06):**
  - People holding "manage roles" (owners by default) clone a template or a custom role, name it and choose its permissions.
  - They can grant only permissions they hold themselves.
  - A custom role belongs to one organization, and can be renamed, edited, and deleted while nobody holds it.
  - An auditor is a custom role with the audit permissions (AUD-04).
- **Role assignments, BREAKING:**
  - A person's access no longer comes from `organization_memberships.role`. It comes from the package's role assignments in that organization, and a person may hold several roles.
  - A membership keeps only the person's status, and a suspended membership grants nothing whatever roles remain.
- **One authorization path (ROL-08, ROL-09, ROL-13):**
  - Policies check, in order, the person's active membership in the record's organization, then the permission, and deny when either cannot be evaluated.
  - Changes apply on the next request.
  - User-administration actions on yourself are refused, so a person who is both staff and learner cannot manage their own record.
- **Owner continuity:** the last owner of an organization cannot lose the owner role or be removed, and only an owner can grant the owner role.
- **Administration UI** under organization settings:
  - a **Roles** page to list roles, view permissions, and create, edit or delete custom roles;
  - a **Permission matrix** of permissions by role (ROL-01);
  - a **roles card** on each user's page to grant and revoke roles;
  - user creation and invitations choose a role from the organization's roles.
- **Audit (ROL-09):** new organization audit actions with before and after values:
  - `role.created`, `role.updated` and `role.deleted`;
  - `member.role_granted` and `member.role_revoked`.

  `member.role_changed` is no longer recorded, but existing entries still display.
- **Tests (TST-03):** a permission-matrix test generated from the catalogue (template × permission), including the staff-and-learner case, plus denied cases for every new page and Action.
- **Data migration:**
  - existing memberships move to role assignments: owner → Owner, admin → Administrator, member → Learner;
  - the demo seeder gives each persona its template;
  - the cross-organization demo user is a training manager in one organization and a teacher in the other.

## Capabilities

### New Capabilities
- `access-control`: the permission catalogue, system role templates, custom roles, role assignments within an organization, the authorization order, owner continuity and the permission matrix.

### Modified Capabilities
- `user-administration`: users are created with a first role; "role change" becomes granting and revoking roles, limited by the actor's own permissions; actions on yourself are refused.
- `organizations`: a membership records status only, settings and member management depend on permissions, and an organization always keeps an owner.
- `audit-log`: role auditing moves to the new role and grant actions with before and after values; reviewing and exporting need the audit permissions instead of the owner or administrator role.
- `demo-accounts`: each demo persona holds the system role template of its user type.

## Impact

- **Dependency:** `spatie/laravel-permission` ^8.5, which adds `config/permission.php` and the package migration.
- **Database:**
  - The package tables are `roles`, `permissions`, `model_has_roles`, `model_has_permissions` and `role_has_permissions`, using the team column `organization_id`.
  - `roles` gains `public_id`.
  - `organization_memberships.role` is dropped after its data moves, and `invitations.role` becomes a role reference.
  - The isolation suite lists the package tables as package-managed, with the reason. Their organization filtering is done by the package's team column and checked by our tests, not by composite foreign keys.
- **Backend:**
  - `OrganizationRole`, `OrganizationPermission` and `App\Domain\Users\RoleAssignment` are replaced by `Permission`, `SystemRole` and `GrantRules`, plus an `Access` service over the package.
  - `HasOrganizations`, the policies, the user, invitation and membership Actions, the demo seeder and `lms:create-admin` change.
  - New Actions for roles and grants.
- **Frontend:**
  - Shared props carry the person's permission keys for the current organization.
  - New `features/access` components and pages, replacing `role-label.ts` and the old role selects.
  - Labels are translated in en and bn.
- **Tests:** about 25 existing files move to helpers that grant a template. There are new access-control, matrix and isolation tests.
- **Out of scope** (each needs its own later change):
  - **Specification requirements this design does not meet yet:**
    - roles at branch, program, course, batch, group or individual-learner scope, and inheritance between scopes (ROL-04, ROL-05);
    - permission locks (ROL-05);
    - assignment start and end dates (ROL-11);
    - custom roles declaring their scope types (ROL-03).
  - **Planned for other changes:**
    - separation of duties (ROL-10);
    - platform authority and support grants (ROL-12, 1.9);
    - re-authentication for role changes (SEC-05, 1.3);
    - invitations by mobile number and membership suspension screens (1.4);
    - ownership transfer.

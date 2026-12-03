# Proposal

## Why

Every later feature (courses, cohorts, assessments, credentials) stores data that belongs to one organization, and a single leak between organizations is the most serious failure the platform can have (business rule 1, TEN-04, TEN-10). Today the app runs on the starter kit's "teams": any user can create one, teams can be personal, slugs change when a team is renamed, non-members get 403 instead of "not found", and nothing stops a query from reading another team's rows. Phase 1 starts here because sub-tasks 1.3 to 1.10 all build on a trustworthy organization context.

This change covers Phase 1 sub-tasks **1.1 Tenancy kernel** and **1.2 Tenant-isolation test suite** (ORG-01 to ORG-05, TEN-01 to TEN-11, business rules 1 and 2, TST-04, TST-06). The rest of Phase 1 follows as separate changes, in this order: audit trail (1.7), roles and permissions (1.5), memberships and invitations (1.4), accounts and MFA (1.3), organization settings (1.6), files (1.8), platform console (1.9), background jobs (1.10).

## What Changes

- **BREAKING** Rename the starter kit's teams to organizations throughout: `organizations`, `organization_memberships`, `invitations`; models, actions, policies, routes, page props, translations and the frontend `features/teams` folder.
- **BREAKING** Users can no longer create or delete organizations, and personal organizations are removed. Organizations are created by an operator (`lms:create-admin`) and, later, the platform console (1.9). An organization has a status (active, suspended, archived), a time zone and a default language.
- **BREAKING** An organization's slug is fixed when it is created, cannot change on rename, and cannot be a reserved word (any top-level route name).
- **BREAKING** Every organization page lives under `/{organization}/...`. That includes the organization's own settings, which move from `/settings/teams/{team}` to `/{organization}/settings/organization`. Non-members and suspended members get "not found", not "forbidden". Active membership is re-checked on every request. The session remembers only the current organization.
- Users who belong to several organizations switch between them by link. After sign-in they land in the organization they used last, if their membership there is still active. A user with no active membership sees a page saying they need an invitation.
- Add branches: they belong to one organization, and each branch's code is unique within it.
- Add an in-house tenancy kernel:
  - a current-organization context for requests and jobs;
  - a resolving middleware that runs before route-model binding;
  - a model trait whose global scope fails closed (it throws when no organization is set), fills `organization_id` on create, and refuses to save a row into another organization;
  - an explicit, allow-listed way to query across organizations;
  - a job contract with queue middleware that restores and clears the context;
  - helpers for cache, lock and rate-limit keys and for storage paths, prefixed by organization;
  - organization-constrained `exists` and `unique` validation rules.
- Add database-level isolation:
  - every tenant-owned table has a unique key on `(organization_id, id)`;
  - a migration helper creates composite foreign keys, so a row can never point at another organization's row;
  - secondary indexes lead with `organization_id`.
- Add public identifiers (ULIDs) for organizations, branches and users. URLs and page props use them instead of integer ids.
- Add the tenant-isolation suite, run as its own CI step before the main tests:
  - a sweep of every organization route that fails when a new route has no isolation fixture;
  - checks that page props carry no foreign identifiers;
  - a schema test that every table has `organization_id` unless it is allow-listed;
  - architecture tests for trait use, scope bypasses and raw queries;
  - job tests that run with no organization context set.
- Demo seeding adds a second organization, and one demo user belongs to both organizations with different roles.

## Capabilities

### New Capabilities
- `organizations`: organization records and their lifecycle status, slugs, branches, memberships with status, switching between organizations, and landing after sign-in.
- `tenant-isolation`: how every request, query, job, cache key, file path and validation rule is confined to one organization, and the release-gating suite that proves it.

### Modified Capabilities
- `user-administration`: requests for users of another organization answer "not found", and users are addressed by public identifier.
- `demo-accounts`: demo seeding creates a second organization, with one demo user in both under different roles.

## Impact

- **Database:** the teams migrations are rewritten as organizations, organization_memberships, invitations and branches. Users gain `public_id`, and `current_team_id` becomes `current_organization_id`. Nothing is in production, so this needs `migrate:fresh --seed` locally. MariaDB and MySQL 8.4 both support the composite keys used.
- **Backend:** about 70 PHP files are renamed or edited: Team*, Membership, HasTeams, the Teams actions, policies, requests, controllers, middleware, Fortify responses, `lms:create-admin`, the demo seeder and the users area. New code goes under `app/Support/Tenancy` and `app/Domain/Organizations`.
- **Frontend:**
  - `features/teams` becomes `features/organizations`;
  - `pages/teams/*` is replaced by an organization settings page;
  - the team switcher becomes an organization switcher of links;
  - `use-team-slug` becomes `use-organization-slug`;
  - Wayfinder routes are regenerated;
  - new strings are added in English and Bengali.
- **Tests and CI:** team tests are renamed. A new `tests/Feature/Tenancy` suite is added in the `isolation` group, with a CI step. Architecture tests gain the tenancy rules.
- **Out of scope:**
  - suspending memberships and inviting by mobile (1.4);
  - roles beyond owner, admin and member (1.5);
  - branch management screens and other organization settings (1.6);
  - audit records (1.7);
  - the file store (1.8);
  - the platform console (1.9);
  - Redis, Horizon and separate bulk queues (1.10);
  - custom domains (ORG-12).

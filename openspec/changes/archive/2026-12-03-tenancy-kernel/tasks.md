# Tasks

## 1. Schema and models (rename teams to organizations)

- [x] 1.1 Replace the teams migrations with `organizations` (public_id, slug, status, timezone, locale, soft deletes), `organization_memberships` (status, unique `(organization_id, id)` and `(organization_id, user_id)`), `invitations` and `branches` (unique `(organization_id, code)`), add `users.public_id` and rename `current_team_id` to `current_organization_id`; add `config/tenancy.php` (reserved slugs, global tables) and `lms.default_timezone`; verify `migrate:fresh` succeeds on `dev_lms` and `test_lms` and the check constraints reject an unknown status
- [x] 1.2 Add the `foreignForOrganization()` Blueprint macro; verify a schema test that builds a throw-away child table and asserts the database rejects a reference to another organization's branch
- [x] 1.3 Rename the models and supporting classes: Team, Membership, TeamInvitation, HasTeams, TeamRole, TeamPermission, UserTeam, TeamPermissions, GeneratesUniqueTeamSlugs, TeamNaming and InvalidTeamName become their Organization equivalents, plus factories; add `HasPublicId` and the `Branch` model and factory; remove `is_personal` and personal-team code; verify Larastan passes and unit tests for naming still pass under their new names
- [x] 1.4 Add the `OrganizationSlugs` domain service (derive, de-duplicate, block reserved words and registered first path segments, immutable after create) and the organization and membership status enums; verify unit tests for duplicate names, reserved words and the update guard on `slug`

## 2. Tenancy kernel

- [x] 2.1 Add `CurrentOrganization` (scoped binding, `NoOrganizationSelected`), `OrganizationScope`, the `BelongsToOrganization` trait (fill on create, `OrganizationMismatch` on save or delete of another organization's row) and `Tenancy::acrossOrganizations()`; apply the trait to memberships, invitations and branches; verify unit and feature tests for fail-closed reads, auto-fill and mismatch refusal
- [x] 2.2 Add `ResolveOrganization` middleware (404 for an unknown organization, a non-member or a suspended member; "organization not available" page for suspended and archived organizations; session and `current_organization_id` update; URL defaults), place it before `SubstituteBindings` in the priority list, and delete `EnsureTeamMembership` and `SetTeamUrlDefaults`; verify feature tests for each case, including suspension taking effect on the next request
- [x] 2.3 Add `UserOrganizations` (active memberships for the switcher, landing choice) and the `/no-organization` page; update the Fortify login, two-factor and passkey responses to land through it; verify sign-in tests for last organization, fallback organization and no organization
- [x] 2.4 Add `OrganizationScopedJob`, `RunsWithOrganization`, `RestoreOrganizationContext` and the `RunsWithoutOrganization` marker; mark `SendOtpSms` as global; verify job tests run with an empty context, two jobs in sequence and a job with no organization
- [x] 2.5 Add `OrganizationKeys` (cache, lock and rate-limit keys, generated storage paths) and `OrganizationRules` (`exists` and `unique` constrained to the current organization); verify unit tests that two organizations get separate keys and paths and that a foreign public id fails `exists`
- [x] 2.6 Document the kernel in `docs/architecture.md` (trait, routes under the prefix, job contract, keys, rules, the bypass allow-list and when to use it); verify the documented snippets match the class names in `app/Support/Tenancy`

## 3. Organization features after the rename

- [x] 3.1 Rename and rewire the actions, policies, requests, controllers, events, rules and notification (CreateOrganization for operators only, RenameOrganization keeping the slug, members and invitations); remove the create, delete, switch and leave endpoints; update `lms:create-admin` and `CreateOrganizationOwner`; verify the renamed organization, member and invitation feature tests, plus new tests that create and delete requests no longer exist
- [x] 3.2 Move every organization route under `{organization}` with `ResolveOrganization`, including `settings/organization` and its members and invitations, route users by `public_id` with binding through the current organization's memberships, and update the users area actions, requests and policies; verify `tests/Feature/Users` (renamed fixtures) and the not-found scenarios in specs/user-administration
- [x] 3.3 Make shared Inertia props and page props use `publicId`, `slug` and names only (`currentOrganization`, `organizations`, users list and edit pages), with `currentOrganization` taken from the session outside the prefix only after a membership re-check; verify prop-key tests on the dashboard, users and organization settings pages
- [x] 3.4 Rename the frontend: `features/teams` → `features/organizations`, the organization settings page replacing `pages/teams/*`, an organization switcher of links, `use-organization-slug`, `types/organizations.ts`, the no-organization and not-available pages; regenerate Wayfinder routes; verify `npm run check`, `npm run types:check` and `npm run build` pass with no remaining `team` identifiers in `resources/js` outside generated folders
- [x] 3.5 Replace "team" wording in `lang/en.json` and `lang/bn.json` with organization wording and add the new strings in both languages; verify `check_lang.py` reports no missing or untranslated keys
- [x] 3.6 Update the demo seeder and `config/demo.php` with the second organization and the training manager belonging to both with different roles, and update README and CLAUDE.md (routes, `migrate:fresh --seed`, cross-organization demo user); verify `tests/Feature/Demo` including a test for the second organization

## 4. Isolation suite and CI gate

- [x] 4.1 Add the `twoOrganizations()` fixture and the route sweep in `tests/Feature/Tenancy` (group `isolation`) with `ROUTE_PARAMETER_FIXTURES`, asserting 404 for a foreign organization, 404 or 422 for foreign child identifiers, and a login redirect for guests; verify it passes and that removing a fixture entry makes it fail naming the route
- [x] 4.2 Add the props leak test over every GET organization page and the schema tests (`organization_id` or `GLOBAL_TABLES`, `(organization_id, id)` unique key, trait use per tenant model); verify they pass and that a temporary table without `organization_id` makes the schema test fail naming it
- [x] 4.3 Add architecture and scan tests: scope bypass only in `TENANCY_BYPASS_ALLOWED`, every job implements exactly one job contract, `CurrentOrganization` used only from Support, Http and Jobs, and no `Rule::exists`, `Rule::unique`, string `exists:` or `unique:` rule, or `DB::table` naming a tenant table outside `OrganizationRules`; remove the now obsolete kit entries from `LayeringTest`; verify `composer test:arch` and the scan test pass
- [x] 4.4 Add the "Tenant isolation suite (release gate)" step to `.github/workflows` running `php artisan test --group=isolation` before the full test step, and note in README that branch protection should require the workflow; verify the workflow file parses and the command passes locally against `test_lms`

## 5. Integration check

- [x] 5.1 Run Pint and Larastan on changed files, the touched test folders (`tests/Feature/Tenancy`, `Organizations`, `Users`, `Auth`, `Demo`, `tests/Unit`, `tests/Arch`), and `openspec validate tenancy-kernel --strict`; then in the browser at http://lms.test sign in as the cross-organization demo user, switch organizations and confirm each shows only its own users, and confirm another organization's user edit address answers "not found"

## Workflow follow-up

- Archive the change after review, syncing the `organizations` and `tenant-isolation` specs and the two modified specs.
- Next Phase 1 change: audit trail (1.7).

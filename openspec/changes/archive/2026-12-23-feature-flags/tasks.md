# Tasks

## 1. Catalogue and resolution rule

- [x] 1.1 Add `App\Enums\Feature` with the 25 keys and the methods of design decision 1, every method a `match` without a default. Add each label and summary to `lang/en.json` and `lang/bn.json`.
  Verify with `tests/Unit/Domain/Features/FeatureCatalogueTest.php`:
  - the keys and defaults equal the lists in the spec (scenario "Catalogue contents");
  - there is no `passkeys` key (scenario "Passkeys");
  - only `plan-billing` is platform-only;
  - every label and summary has an entry in both language files.
- [x] 1.2 Add `App\Domain\Features\FeatureResolution` and `FeatureState` with the five sources (design decision 5).
  Verify with `tests/Unit/Domain/Features/FeatureResolutionTest.php`, one case per branch of the order in the spec:
  - not available wins over everything, including a locked-on platform row;
  - a platform lock wins over the organization's choice;
  - the organization's choice wins over the platform default;
  - the platform default wins over the catalogue default;
  - with no rows the catalogue default applies (scenario "No settings at all").

## 2. Storage and the `Features` service

- [x] 2.1 Add the migration for `platform_feature_flags` and `organization_feature_flags` (design decision 4), the two models with factories, and `platform_feature_flags` in `global_tables` of `config/tenancy.php`.
  Verify:
  - `herd php artisan migrate` runs on `dev_lms`, and `migrate:rollback --step=1` then `migrate` runs clean;
  - `herd php artisan test tests/Feature/Tenancy/SchemaIsolationTest.php tests/Feature/Tenancy/CompositeForeignKeyTest.php` passes;
  - a test saves the same key for two organizations and is refused a second row for the same organization and key.
- [x] 2.2 Add `lms.features.available` (empty) to `config/lms.php`, and `App\Support\Features\Features` as a scoped binding in `AppServiceProvider` (design decisions 3 and 5).
  Verify with `tests/Feature/Features/FeaturesServiceTest.php`:
  - every module is off while the available list is empty, whatever rows exist (scenario "Module not built yet");
  - a prepared locked-off default applies as soon as the key is on the list (scenario "Module becomes available");
  - scenarios "Default changed", "Flag locked off", "Default changes after a choice" and "Lock removed";
  - one organization's choice does not change another's state;
  - a row whose key is not in the catalogue is ignored;
  - asking twice in one request runs each table's query once.

## 3. Permission and audit catalogue

- [x] 3.1 Add `Permission::ManageFeatures` (`feature:manage`) and answer every `match` as in design decision 7. Add its label to both language files and run `herd php artisan lms:sync-permissions`.
  Verify:
  - `herd php artisan test tests/Feature/Access/MatrixTest.php tests/Feature/Access/SyncPermissionsTest.php` passes;
  - the owner and administrator templates hold the permission and no other template does;
  - it is not in `Permission::supportViewSet()`.
- [x] 3.2 Add `AuditActionGroup::Features`, `AuditAction::FeatureChanged` and `AuditAction::PlatformFeatureChanged` with labels in both language files, and `AuditSubject::forFeature()` (design decision 12).
  Verify:
  - `PlatformFeatureChanged->isPlatform()` is true and `FeatureChanged->isPlatform()` is false;
  - `herd php artisan test tests/Feature/Audit` passes;
  - the audit page's action filter lists the new group.

## 4. Actions

- [x] 4.1 Add `App\Actions\Features\SetPlatformFeature` (design decision 6).
  Verify with `tests/Feature/Features/SetPlatformFeatureActionTest.php`:
  - the first call creates the row and the second updates it;
  - one platform entry holds the default and lock before and after, with the administrator as actor, and no organization history gains an entry (scenario "Platform locks a flag");
  - a call that changes nothing writes no row change and no entry;
  - a failure inside the transaction leaves neither row nor entry;
  - `Features` returns the new state in the same request.
- [x] 4.2 Add `App\Actions\Features\SetOrganizationFeature` with `FeatureNotOffered` and `FeatureLocked` (design decision 6).
  Verify with `tests/Feature/Features/SetOrganizationFeatureActionTest.php`:
  - scenario "Owner switches a module on", including that another organization is unchanged;
  - one organization entry with the flag as subject and the state before and after (scenario "Organization switches a module on");
  - a locked flag throws `FeatureLocked`, keeps the earlier choice and writes no entry (scenarios "Change to a locked flag" and "Refused change");
  - an unavailable key and `plan-billing` throw `FeatureNotOffered`;
  - the same state again writes no entry (scenario "Same state again");
  - `herd php artisan test tests/Arch/AuditTest.php` passes without a new exception.

## 5. Platform features page

- [x] 5.1 Add the two platform routes inside the `EnsurePlatformAdministrator` group, `Platform\FeatureController`, its form request and `App\Data\PlatformFeatureRow` (design decisions 7 and 8).
  Verify with `tests/Feature/Platform/FeaturesPageTest.php`:
  - a platform administrator gets the page component with 25 rows and the exact set of prop keys;
  - platform support and an organization owner get 404 on both routes, and the flag is unchanged (scenarios "Platform support" and "Organization owner");
  - a guest is sent to sign in;
  - a change without a recently confirmed password is sent to the confirmation page and changes nothing until confirmed (scenario "Password not confirmed recently");
  - an unknown key answers 404 (scenario "Unknown flag");
  - `enabled` and `locked` must be booleans.
- [x] 5.2 Add `pages/platform/features/index.tsx`, the table and edit dialog in `resources/js/features/feature-flags/`, the "Features" entry in the platform navigation for administrators only, and the en and bn strings (design decision 11).
  Verify:
  - `npm run check` and `npm run types:check` pass;
  - in the browser at `http://lms.test/platform/features`, as a platform administrator: the table lists 25 flags with "Not built yet" badges, and saving a default and a lock shows the new values after reload;
  - the page is usable by keyboard alone, and the dialog returns focus to the row's button.

## 6. Organization features page

- [x] 6.1 Add `OrganizationPolicy::manageFeatures()`, the two organization routes, `Organizations\FeatureController`, its form request and `App\Data\OrganizationFeatureRow` (design decisions 7 and 8). Add a `feature` entry to `routeParameterFixtures()` and make the sweep skip the "another organization's records" check for a parameter that names no organization record.
  Verify with `tests/Feature/Features/OrganizationFeaturesHttpTest.php`:
  - an owner and an administrator get the page with the exact set of prop keys, listing only available flags that organizations may change;
  - the page reports that nothing is available while the list is empty (scenario "No module available");
  - a locked flag is listed as on, locked, with its source (scenario "Locked module");
  - a teacher is refused on both routes (scenario "Teacher refused");
  - a change to a locked flag redirects back with the message and changes nothing;
  - an unknown key, an unavailable key and `plan-billing` answer 404 (scenario "Platform-only flag");
  - `herd php artisan test --group=isolation` passes, including scenario "Another organization's address".
- [x] 6.2 Add `pages/organizations/features.tsx`, its list component with the state badge, source text and switch button, the "Features" link in the settings navigation for holders of `feature:manage`, and the en and bn strings (design decision 11).
  Verify:
  - `npm run check` and `npm run types:check` pass;
  - in the browser, as the demo owner: the link is shown and the page shows the empty state;
  - as the demo teacher: no link, and the address is refused.

## 7. Gate, shared prop and documentation

- [x] 7.1 Add `App\Http\Middleware\EnsureFeatureEnabled` with the `feature` alias (design decision 9).
  Verify with `tests/Feature/Features/EnsureFeatureEnabledTest.php`, on a route the test registers under `{organization}`:
  - 404 while the module is off, for an owner (scenario "Module off");
  - the page is served once the module is on (scenario "Module on");
  - a member who had the page open gets 404 on the request after an owner switches the module off (scenario "Next request");
  - the middleware throws on a route without an organization.
- [x] 7.2 Share `features` from `HandleInertiaRequests`, and add `resources/js/hooks/use-feature.ts` with the key union type (design decision 9).
  Verify:
  - a test with a module on in organization A and off in B finds the key in A's page data and not in B's (scenario "Module on in one organization only");
  - the prop is an empty list on a page without an organization;
  - `herd php artisan test tests/Feature/Tenancy/PagePropsIsolationTest.php` passes;
  - `npm run types:check` passes.
- [x] 7.3 Add a "Feature flags" section to `docs/architecture.md`: the catalogue, the two tables, the resolution order, and the three steps by which a later change switches its module on (add the key to `lms.features.available`, put `feature:<key>` on its routes, read `useFeature` in its navigation). Add the step to "Checklist for adding a feature", and the hook to `docs/frontend-conventions.md`.
  Verify by following the three steps with a throwaway key and route in a scratch test: the route answers 404 until the key is listed and switched on.

## 8. Integration checks

- [x] 8.1 Run the checks for everything this change touched: `herd php artisan test tests/Feature/Features tests/Unit/Domain/Features tests/Feature/Platform tests/Feature/Access tests/Feature/Audit tests/Arch`, `herd php artisan test --group=isolation`, Pint and Larastan on the changed PHP files, `npm run check`, `npm run types:check` and `npm run build`. All pass.
- [x] 8.2 Run `openspec validate feature-flags --strict` and confirm every scenario in both spec deltas is named by a task above.

## Workflow follow-up

- If `accounts-and-authentication` merges first, apply the three joins of design decision 10 on this branch before merging. If this change merges first, that change applies them.
- Archive the change and sync its specs after it is merged.

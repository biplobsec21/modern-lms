# Design

## Context

See proposal.md for the motivation. What shapes the approach:

- Nothing optional is built yet. This change delivers the mechanism and no module that uses it, so the first real consumer arrives in a later change.
- The codebase already has the patterns a flag needs:
  - a code-defined catalogue whose methods are `match` expressions without a default (`App\Enums\Permission`);
  - a scoped service that answers a question about an organization passed as an argument (`Access`, `SupportGrants`);
  - a console group for platform administrators only (`EnsurePlatformAdministrator`, used by the queues page);
  - audit entries written inside the Action's transaction, in one of two histories.
- The tenancy kernel requires every table to be either organization-owned (with `organization_id`, `BelongsToOrganization` and the `(organization_id, id)` key) or listed in `config/tenancy.php` as global. The isolation suite fails otherwise.
- The `accounts-and-authentication` change (Phase 1.3) is being proposed in parallel and edits some of the same files. Decision 10 lists where the two meet.
- The spec recommends Pennant for feature flags (OPS-08, marked as engineering judgment). It is not installed.

## Goals / Non-Goals

**Goals:**

- One place that answers "is this module on for this organization", usable from a route, an Action, a job and a page.
- A later change switches its module on with three small edits: mark it available, put the middleware on its routes, read the hook in its navigation.
- A flag that is off fails closed: an unknown organization, an unavailable module or a missing row never reads as "on".

**Non-Goals:**

- A general settings store. Flags are booleans for the modules of section 5.1 and nothing else.
- Percentage roll-outs, per-user flags and experiments.
- Caching flag state between requests.

## Decisions

### 1. The catalogue is an enum

`App\Enums\Feature`, a string-backed enum with kebab-case values (`ai-features`). Like `Permission`, every method is a `match` without a default, so a new case cannot be added without answering each one:

| Method | Answers |
| --- | --- |
| `label()` | English label, also the translation key |
| `summary()` | one sentence on what the module adds, shown on both pages |
| `requirements()` | the requirement groups from section 5.1, for the platform page |
| `enabledByDefault()` | the catalogue default |
| `isPlatformOnly()` | true for `plan-billing` only |

The 25 keys and defaults are in the `feature-flags` spec ("Catalogue contents"). Keys are stable: once a key has a row or an audit entry it is never renamed.

Alternative considered: a config array. Rejected because a missing label or default would show up at run time, not when the tests run.

### 2. Passkeys have no flag

Section 5.1 lists "Social sign-in and passkeys" with passkeys on. A passkey is used at sign-in, before the organization is known, and one account can belong to several organizations, so an organization flag cannot govern it. Phase 1.3 also makes passkeys a core second factor. The row therefore gets one flag, `social-sign-in`.

Alternative considered: a platform-only `passkeys` flag. Rejected for now: it would have to gate sign-in code that Phase 1.3 is rewriting, and nobody has asked to switch passkeys off for a whole deployment. It can be added later without a migration.

### 3. Availability is a list in `config/lms.php`

`lms.features.available` is a list of keys, empty in this change. The change that builds a module adds its key. The value is written in the config file, not read from the environment, so nobody can switch on a module that the code does not contain.

`Features` treats a module that is not on the list as off. Tests set the list with `config()`.

Alternative considered: an `isAvailable()` method on the enum. Rejected because tests could not exercise an available module until a real one exists.

### 4. Two tables, written by this application

| Table | Kind | Columns | Keys |
| --- | --- | --- | --- |
| `platform_feature_flags` | global, listed in `config/tenancy.php` | `feature`, `enabled`, `locked`, timestamps | unique `feature` |
| `organization_feature_flags` | organization-owned | `organization_id`, `feature`, `enabled`, timestamps | unique `(organization_id, feature)`, unique `(organization_id, id)`, foreign key to `organizations` |

A row exists only once someone has set the flag. No row means "use the level above". Rows whose key is no longer in the catalogue are ignored on read.

Models: `PlatformFeatureFlag` and `OrganizationFeatureFlag` (with `BelongsToOrganization`). The `feature` column casts to the enum.

Course flags will get their own course-owned table in Phase 2. Organization locks over courses arrive with it, which is why `organization_feature_flags` has no `locked` column yet.

Alternatives considered:

- **One table with a nullable `organization_id`.** Rejected: the isolation suite treats a table as either global or organization-owned, and a mixed table would need an exception in the kernel.
- **Pennant.** Rejected. Its database driver stores the resolved value for each feature and scope the first time it is asked, so a changed platform default would not reach organizations that had already been asked. It has no lock, its `features` table has no `organization_id` for the isolation suite, and it keeps no before and after values for the audit entry. A custom Pennant driver could do all this, but then Pennant would add only its facade. This departs from the OPS-08 recommendation; the owner should confirm it at review.

### 5. Resolution: a pure rule and a scoped service

- `App\Domain\Features\FeatureResolution` holds the order from the spec ("Resolving the state of a module") on plain values: available, platform row (enabled, locked) or none, organization choice or none, catalogue default. It returns a `FeatureState`: whether the module is on, and the source (`unavailable`, `platform-lock`, `organization-choice`, `platform-default`, `catalogue-default`). Unit-tested without the database.
- `App\Support\Features\Features` is a scoped service, registered like `Access`. It always takes the organization as an argument and never reads the current organization, so Actions and jobs can use it:
  - `enabled(Feature, Organization): bool`
  - `state(Feature, Organization): FeatureState`
  - `enabledFor(Organization): list<Feature>`
  - `platformSettings()`, for the platform page.
- It reads each table once per request or job (all platform rows; all rows of one organization) and keeps the result. The two Actions clear it after writing. There is no cache between requests, so a change applies on the next request, as role changes do.

Alternative considered: caching in the tenant-aware cache. Rejected for now: two indexed reads of tiny tables per request is cheap, and a cache adds an invalidation path across organizations for every platform change.

### 6. Actions and domain rules

- `App\Actions\Features\SetPlatformFeature::handle(User $actor, Feature $feature, bool $enabled, bool $locked)`. In one transaction: lock the row, create or update it, record the entry, clear `Features`. It does nothing when both values already match what is in force.
- `App\Actions\Features\SetOrganizationFeature::handle(User $actor, Organization $organization, Feature $feature, bool $enabled)`. In one transaction: check the rules below, lock the organization's row, create or update it, record the entry, clear `Features`. It does nothing when the organization has already chosen that state.
- Domain exceptions in `App\Domain\Features`, enforced by the Action whatever the channel:
  - `FeatureNotOffered`: the module is not available, or is platform-only;
  - `FeatureLocked`: the platform has locked it. Its message is the one the spec asks for.

No event is dispatched: nothing listens yet. The module that needs to react to being switched off adds the event with its listener.

### 7. Who may change a flag

- **Organization.** New `Permission::ManageFeatures` (`feature:manage`): group Organization, not separate, held by the owner and administrator templates, not viewable under a support grant. `OrganizationPolicy::manageFeatures()` asks `Access::allows()`.
- **Platform.** The two routes sit in the existing `EnsurePlatformAdministrator` group of `routes/platform.php`, inside the console group, so they inherit the console's sign-in and second-factor rules as they are today and as Phase 1.3 changes them. The write also has `RequireRecentPassword` and `throttle:20,1`, like organization status changes.

Platform support cannot see either page. Diagnosing "why is this module missing" under a support grant is left out; it would need a new view-only permission.

### 8. Routes and controllers

| Route | Name | Controller |
| --- | --- | --- |
| `GET /platform/features` | `platform.features.index` | `Platform\FeatureController@index` |
| `PUT /platform/features/{feature}` | `platform.features.update` | `Platform\FeatureController@update` |
| `GET /{organization}/settings/features` | `organization.features.index` | `Organizations\FeatureController@index` |
| `PUT /{organization}/settings/features/{feature}` | `organization.features.update` | `Organizations\FeatureController@update` |

`{feature}` is a catalogue key, not organization data. An unknown key answers 404 on both sides. On the organization side a key that is not available or is platform-only also answers 404, before the Action is reached; a locked flag reaches the Action and comes back as a domain conflict with its message.

Page data comes from two small classes in `app/Data`: `PlatformFeatureRow` (key, label, summary, requirements, catalogue default, platform default, locked, available) and `OrganizationFeatureRow` (key, label, summary, on, source, locked).

### 9. Asking from routes and pages

- **Routes.** `App\Http\Middleware\EnsureFeatureEnabled`, aliased `feature`: `->middleware('feature:ai-features')`. It runs after `ResolveOrganization`, takes the organization from the route and answers 404 when the module is off. It throws when the route has no organization, so a mistake is caught by the first test of the route.
- **Actions and jobs** call `Features::enabled()` themselves when a module can also be reached without a route.
- **Pages.** `HandleInertiaRequests` shares `features`: the keys that are on for the current organization, and an empty list when there is none. It is a lazy closure, like `permissions`. `resources/js/hooks/use-feature.ts` exposes `useFeature('ai-features')`, typed with a union of the keys.

### 10. Where this change meets Phase 1.3

No requirement of one change contradicts the other. Three joins need a line of code in whichever change merges second:

| Join | What to do |
| --- | --- |
| Phase 1.3 adds `Permission::requiresSecondFactor()`, a `match` without a default | `ManageFeatures` answers false. Owners and administrators need a factor through their role already, and ACC-02 does not list this permission. |
| Phase 1.3 keeps an allow-list of shared props during a view-as visit | Add `features`. It holds only the current organization's module keys. |
| Phase 1.3 changes how tests act as a privileged user | The tests of this change use that helper for owners, administrators and platform administrators. |

Phase 1.3 also switches learner-number sign-in and profile photos on per organization. Those are organization settings stored with the organization, not modules of section 5.1, and they stay outside the catalogue.

View-as visits are read-only, so a flag change during one is refused by Phase 1.3's own enforcement. Nothing is needed here.

### 11. Pages

- **Platform → Features** (`pages/platform/features/index.tsx`): one compact table of all 25 flags with label, requirement groups, catalogue default, platform default, lock, and a "Not built yet" badge. Each row opens an edit dialog with the default and the lock, saved in one request. The dialog says who is affected: every organization that has not chosen for itself, or every organization when locked.
- **Organization → Settings → Features** (`pages/organizations/features.tsx`): the available flags, each with an "On" or "Off" badge, where the state comes from, and a "Switch on" or "Switch off" button. The project has no switch component, and a button with a plain label needs no new dependency. A locked flag shows its state and "Managed by the platform" in place of the button. The page has an empty state while nothing is available. The settings navigation shows the link to holders of `feature:manage`.
- Components, types and the dialogs live in `resources/js/features/feature-flags/`. Form controls go through `components/form/field.tsx`.

Alternative considered: showing organizations the whole catalogue, with unbuilt modules marked. Rejected: it shows customers a roadmap of things they cannot use. The cost is an empty organization page until the first optional module ships.

### 12. Audit

- `AuditAction::FeatureChanged` (`feature.changed`), in a new `AuditActionGroup::Features`, written with `AuditLog::record()` to the organization's history. Changes: the state before and after, and whether an earlier choice existed.
- `AuditAction::PlatformFeatureChanged` (`platform.feature_changed`), in the existing platform group, written with `recordPlatform()`. Changes: default and lock, before and after.
- The subject is the flag: `AuditSubject::forFeature()` gives type `feature`, the key as identifier and the label.

## Risks / Trade-offs

- [Both changes edit `Permission`, `AuditAction`, `lang/en.json`, `lang/bn.json`, both route files, the navigation, `HandleInertiaRequests` and `docs/architecture.md`] → Every edit here is an added line or block. Whichever branch merges second resolves the overlap and applies decision 10. The relevant tests (`MatrixTest`, `PagePropsIsolationTest`, the audit architecture test) fail loudly if a join is missed.
- [The organization page is empty until an optional module ships] → Accepted; see decision 11. Tests cover the page with an available module set through config.
- [A platform administrator flips a default and changes many organizations at once] → The dialog states the reach, the write needs a fresh password, and the platform history records before and after.
- [A module is switched off while it holds data] → The flag only refuses access. Data stays. What else must happen (pausing schedules, hiding links in old content) is decided by each module's own change.
- [Nothing uses the mechanism yet, so a design flaw may show only with the first module] → The middleware and the hook are tested with a route and a key registered by the tests. The first module's change may adjust them.

## Migration Plan

1. Deploy the migration (two new tables, nothing existing changes).
2. Run `herd php artisan lms:sync-permissions`, as on every deploy, to create `feature:manage` and add it to the two templates.

Rollback: revert the code and run `lms:sync-permissions` (it deletes the removed permission), then drop the two tables. No other data depends on them.

## Open Questions

- Whether the vocational suite also needs one flag per requirement group (product decision 28). Decide when Phase 9 starts; adding flags needs no migration.
- Whether the forums default should later follow an organization's age settings. Decide with PRV-09 in Phase 7.1.
- Whether the platform needs to switch a module on for one organization only. That is an entitlement (ORG-10, BIL-02) and belongs to Phase 10.8.

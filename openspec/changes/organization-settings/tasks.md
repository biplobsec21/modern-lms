# Tasks

## 1. Organization profile

- [x] 1.1 Add the migration for `contact_email`, `contact_phone` and `contact_address` on `organizations`, with a reversible `down()` (design decision 1). Update `Organization` (fillable, `@property` docs) and `OrganizationFactory`. Add `locales` to `config/lms.php` (design decision 3). Verify:
  - `migrate` and `migrate:rollback --step=1` both succeed on `test_lms`;
  - Larastan passes on the model.
- [x] 1.2 Replace `RenameOrganization` with `UpdateOrganizationProfile` (design decision 2):
  - name normalization and checks as before;
  - email lowercased;
  - phone parsed to E.164 with the platform region, any valid number type;
  - time zone validated with `timezone:all`, and language from `lms.locales`;
  - row lock;
  - audit `organization.renamed` (plus the `OrganizationRenamed` event) for a name change, and one `organization.updated` with before and after values for the other changed fields;
  - nothing recorded when nothing changes.

  Add the `OrganizationUpdated` `AuditAction` case with its en and bn label. Extend `SaveOrganizationRequest` with the new fields. In `OrganizationController::edit`, send `profile` (contact fields, `timezone`, `locale`, `status`), `timezones` and `locales`.

  Verify with an action test and `tests/Feature/Organizations/OrganizationTest.php`:
  - every "Organization settings page" scenario: owner updates the profile, invalid values give field errors, and a member without permission is refused;
  - the two audit entries and the no-change case;
  - the slug unchanged.
- [x] 1.3 Build the "Organization profile" card in `resources/js/features/organizations/`, replacing the name form:
  - name, contact email, phone (`type="tel"`), address, a searchable time zone select, a language select and a read-only status badge;
  - every field through `components/form/field.tsx`;
  - add the en and bn strings.

  Verify with `npm run check`, `npm run types:check` and `npm run build`, and with an HTTP test of the page's `profile`, `timezones` and `locales` props.

## 2. Language and time zone in use

- [x] 2.1 Add the `SetLocale` web middleware before `HandleInertiaRequests` (design decision 4). It picks the address organization (active members only), then the session organization through `UserOrganizations::fromSession`, then `app.locale`, and sets the app and Carbon locales. Verify with `tests/Feature/Tenancy/OrganizationLocaleTest.php`:
  - a Bangla organization's page has `locale` "bn" and Bangla translations, and a success toast after saving is in Bangla;
  - switching to an English organization gives "en";
  - account settings follow the session organization;
  - the sign-in page uses the default;
  - an outsider's or suspended member's 404 for a Bangla organization stays in the default language.

  Add the test to the isolation group.
- [x] 2.2 Add `timezone` and `locale` to `UserOrganization`. Add the `useDateFormat()` hook with `dateTime`, `date`, `time` and date-only formatters (design decision 5). Switch the dashboard cards, users table, user details, invitation row and card, and audit table to it, and drop the audit page's own `timezone` prop. Verify:
  - `npm run check`, `types:check` and `build` pass;
  - an HTTP test asserts `currentOrganization.timezone` and `currentOrganization.locale`;
  - the audit page tests are updated for the removed prop;
  - a grep shows no `new Intl.DateTimeFormat` left outside the hook.

## 3. Academic periods

- [x] 3.1 Create the `academic_periods` migration (design decision 6):
  - unique `(organization_id, id)` and `(organization_id, name)`;
  - check constraints on the date order.

  Add the `AcademicPeriod` model (`BelongsToOrganization`, `HasPublicId`, date casts, `public_id` route key), its factory, and the `PeriodDates` Domain rule with a unit test. Verify:
  - `tests/Migrations` inserts a row violating each check constraint and expects a database error;
  - the unit test covers end before start, grade close before end and equal dates.
- [x] 3.2 Add `Permission::ManageAcademicPeriods` (group, label in en and bn, held by owner, administrator and training manager, not separate) and `AcademicPeriodPolicy` (design decision 7). Run `lms:sync-permissions`. Verify that `tests/Feature/Access/MatrixTest.php` passes with the new permission across all templates.
- [x] 3.3 Add `CreateAcademicPeriod`, `UpdateAcademicPeriod` and `DeleteAcademicPeriod`:
  - names are squished;
  - dates are checked by `PeriodDates`;
  - the audit actions are `period.created`, `period.updated` and `period.deleted`, in a new "Periods" area with en and bn labels, the subject labelled by the period name and dates as `Y-m-d`.

  Add form requests, with a field error for a duplicate name ignoring case and spaces, a thin `AcademicPeriodController` and the routes (design decision 8). Verify with `tests/Feature/Periods/AcademicPeriodTest.php`, covering every scenario in the `academic-periods` spec:
  - created, edited and deleted;
  - date-order and duplicate-name field errors;
  - the same name in another organization;
  - overlap allowed;
  - a teacher refused on every route;
  - the audit entries, and no entry for a refused save.

  Add the period routes and a period fixture to `RouteIsolationTest` and `PagePropsIsolationTest`.
- [x] 3.4 Build the Periods page in `resources/js/features/periods/`:
  - a compact table, newest start date first;
  - create and edit in a dialog, with fields through `field.tsx`;
  - delete through the confirm dialog;
  - dates shown with the date-only formatter.

  Add "Periods" to the settings layout and to the sidebar's Settings group, for `period:manage` only, with en and bn strings. Verify:
  - `npm run check`, `types:check` and `build` pass;
  - an HTTP test of the page props;
  - a test that the shared `permissions` prop lacks `period:manage` for a teacher.

## 4. Demo data and documentation

- [x] 4.1 Seed two periods in each demo organization in `DemoUserSeeder`, resetting them on a re-run, and list them in the README demo section. Verify with `tests/Feature/Demo`: the seeder creates them, and running it twice still leaves exactly two.
- [x] 4.2 Update `docs/architecture.md`:
  - how a request's language is chosen (`SetLocale`, with the order and the membership check);
  - `useDateFormat` as the only way to format dates on screen;
  - the academic periods table as a parent for later composite foreign keys.

  Update the README:
  - the organization profile fields;
  - language and time zone behaviour;
  - the Periods tab and its permission;
  - the `lms:sync-permissions` deploy step.

  Verify by reading the changed sections against the specs.

## 5. Verification

- [x] 5.1 Run Pint, Larastan, `npm run check`, `npm run types:check`, `npm run build`, the touched test folders (`tests/Feature/Organizations`, `Periods`, `Tenancy`, `Access`, `Audit`, `Users`, `Demo`, `tests/Migrations`, `tests/Unit`, `tests/Arch`), `--group=isolation`, and `openspec validate organization-settings --strict`. Then check against the running app:
  - the owner sets the contact details, time zone "Asia/Kolkata" and Bangla, and the interface switches to Bangla;
  - dates on the users list follow the new zone;
  - the training manager, who is also in the English Demo Skills Institute, sees English after switching there;
  - the training manager creates, edits and deletes a period, and a teacher sees no Periods tab;
  - `lms:audit:verify` reports all chains intact.

## Workflow follow-up

- Archive the change after review, syncing the `academic-periods`, `organizations` and `audit-log` specs.

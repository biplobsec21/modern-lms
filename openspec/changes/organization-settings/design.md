# Design: Organization settings

## Context

See proposal.md for the motivation. The current state that shapes the approach:

- **Organizations table.** `organizations` already has `timezone` and `locale` columns, filled at creation from `lms.default_timezone` and `app.locale`. Nothing reads them, except the audit log, which converts dates with the organization's time zone.
- **Settings page.** `settings/organization` has a name form (`RenameOrganization`, audit `organization.renamed`), the members list and the invitations list. Editing is gated by "update organization", which the owner and administrator templates hold.
- **Interface language.** It is always `app.locale`. `HandleInertiaRequests` shares `locale`, `direction` and a once-prop `translations.{locale}`. It is in the `web` group, so it runs before the route middleware `ResolveOrganization`. The route is already matched at that point, so `$request->route('organization')` holds the slug string.
- **Dates on screen.** Frontend components build `Intl.DateTimeFormat` with the browser's time zone, except the audit table, which passes the organization zone it receives as a prop.
- **Organization-owned tables.** These follow `docs/architecture.md`: `BelongsToOrganization`, a `public_id` route key, a unique `(organization_id, id)` key, and the isolation sweep.

## Goals / Non-Goals

**Goals:**
- One place decides the interface language of a request, before any Inertia prop is built.
- Every date and time on organization pages goes through one shared formatter that uses the organization's zone.
- Periods are a plain organization-owned table that later phases can reference with composite foreign keys.

**Non-Goals:**
- The "in use" checks on periods (batches, grades): later changes add them where the references are created.
- A personal language or time zone preference (ACC-06). The language rule below leaves room for it to take precedence.
- Translating organization-authored content.

## Decisions

### 1. Contact details are columns on `organizations`

- **New columns:**
  - `contact_email` (nullable string, 255);
  - `contact_phone` (nullable string, 20);
  - `contact_address` (nullable text, at most 500 characters by validation).
- **Phone:** parsed with the platform phone region and stored in E.164. Any valid number type is accepted, landlines included, because an office number is common.
- **Alternative considered:** a JSON `profile` column. It was rejected because validation, audit diffs and later queries (for example, on certificates) are simpler with real columns.

### 2. One profile action; renames keep their own audit entry

- `UpdateOrganizationProfile` replaces `RenameOrganization`. It locks the row, normalizes and checks the name with `OrganizationNaming` as today, and validates the time zone and language again inside the action.
- **Audit:**
  - a name change records `organization.renamed`, as today, and dispatches `OrganizationRenamed`;
  - changes to any of contact email, phone, address, time zone or language record one `organization.updated` entry, with before and after values for the fields that changed;
  - a save that changes nothing records nothing.
- **Alternative considered:** a single `organization.updated` entry for everything. It was rejected because existing history and the audit filters already treat renames as their own action.

### 3. Supported languages come from configuration

- `config/lms.php` gains `locales => ['en' => 'English', 'bn' => 'বাংলা']`. Labels are in their own language, so they need no translation.
- Validation uses `Rule::in(array_keys(...))`. The time zone uses Laravel's `timezone:all` rule.
- The settings page receives `timezones` (from `DateTimeZone::listIdentifiers()`) and `locales` as props, only on that page.
- The time zone control is a searchable select built from the existing form components through `field.tsx`.

### 4. A `SetLocale` middleware decides the language before Inertia shares props

A new web-group middleware is placed before `HandleInertiaRequests`. It picks the locale in this order:

1. **The organization in the address:** the route's `organization` slug, but only when the signed-in user is an active member. Otherwise the request 404s in `ResolveOrganization`, and the 404 page must not reveal another organization's language.
2. **The organization in the session:** for account pages, through `UserOrganizations::fromSession`, which re-checks membership.
3. **The platform default** (`app.locale`).

It calls `app()->setLocale()` and `Carbon::setLocale()`. `HandleInertiaRequests` keeps reading `app()->getLocale()`, so `locale`, `direction` and the `translations.{locale}` once-prop follow automatically. A switch between organizations with different languages fetches the new strings, because the once-prop key changes.

When the personal preference arrives, it slots in as step 0.

**Alternatives considered:**
- *Setting the locale in `ResolveOrganization`.* It runs after the shared props are computed, and it does not cover account pages.
- *Making the shared props lazy.* The once-prop key is computed eagerly.

### 5. The organization's time zone reaches the frontend through `currentOrganization`

- `UserOrganization` gains `timezone` and `locale`.
- A new hook, `useDateFormat()` in `resources/js/hooks/`, returns formatters (`dateTime`, `date`, `time`) built with the active locale and `currentOrganization.timezone`. Without a current organization it falls back to the browser zone.
- **Date-only values** (period dates, `YYYY-MM-DD`) are formatted as calendar dates with `timeZone: 'UTC'` from a UTC-midnight date, so they never shift a day.
- **Components switched to the hook:** the dashboard sample cards, users table and user details, invitation rows and cards, and the audit table. The audit page drops its own `timezone` prop.
- **Server-side,** timestamps stay UTC ISO strings. Day-boundary filters (audit) keep using the organization's zone, as today.

### 6. `academic_periods` table and model

- **Columns:**
  - `id`, `public_id` (ULID, unique);
  - `organization_id` (FK, restrict on delete), with unique `(organization_id, id)`;
  - `name` (string, 120);
  - `starts_on`, `ends_on`, `grades_close_on` (`date`);
  - timestamps.
- **Name uniqueness:** a unique `(organization_id, name)` index. Names are trimmed and squished before saving, and the default collations on MariaDB and MySQL 8.4 compare case-insensitively, so " 2027 intake 1 " collides with "2027 Intake 1". The form request also checks, for a field error.
- **Date order:** check constraints `ends_on >= starts_on` and `grades_close_on >= ends_on`. Both databases enforce them. The Domain rule `PeriodDates` gives the field errors and has a unit test.
- **Model:** `AcademicPeriod`, using `BelongsToOrganization` and `HasPublicId`, with `public_id` as route key and `date` casts.
- **Deletion:** a hard delete. Nothing references a period yet; later references add their own restrict and "in use" checks.

### 7. Permission, policy and actions

- **Permission:** `Permission::ManageAcademicPeriods = 'period:manage'`:
  - group Organization, label "Manage academic periods";
  - held by owner, administrator and training manager;
  - not separate.
- **Policy:** `AcademicPeriodPolicy` covers viewAny, create, update and delete, all through `Access::allows`.
- **Actions:** `CreateAcademicPeriod`, `UpdateAcademicPeriod` and `DeleteAcademicPeriod` record `period.created`, `period.updated` and `period.deleted`:
  - the audit group is a new "Periods" area, with en and bn labels;
  - the subject is the period, labelled by its name;
  - values are logged as `Y-m-d` strings.

### 8. Routes and screens

- **Routes,** in `routes/organization.php`:
  - `GET settings/periods` (`organization.periods.index`);
  - `POST settings/periods`;
  - `PUT settings/periods/{period}`;
  - `DELETE settings/periods/{period}`.

  `{period}` binds by `public_id` within the organization. All of them join the isolation sweep.
- **Periods page:** a compact table (name, start, end, grade close), with create and edit in a dialog and delete through the confirm dialog. Domain code lives in `resources/js/features/periods/`.
- **Navigation:** the settings layout and the sidebar's Settings group show "Periods" only to holders of `period:manage`, using the shared `permissions` prop.
- **Organization page:** the name form becomes an "Organization profile" card with name, contact email, phone (a `type="tel"` input through `field.tsx`), address, time zone, language, and a read-only status badge. Members and invitations stay as they are.

### 9. Demo data

`DemoUserSeeder` gives each demo organization two periods, for example "2027 Intake 1" and "2027 Intake 2". Running it again resets them.

## Risks / Trade-offs

- **[A member of two organizations sees the language change when switching]** → This is expected from the spec until personal preferences arrive (ACC-06). The switcher shows organization names, so the change is understandable.
- **[Bangla strings are incomplete for future features]** → Missing keys fall back to English (already layered in `HandleInertiaRequests`), and the en/bn key-parity check stays in place.
- **[`SetLocale` adds a membership lookup per signed-in request]** → It is `UserOrganizations::activeFor`: two small indexed queries, the same ones the switcher prop runs. Sharing that result within a request is a later optimization if profiling shows a need.
- **[Date-only values shifting by a day in some zones]** → The dedicated date-only formatter, plus a test of the hook's output in a far-west zone.
- **[Check constraints differ between MariaDB and MySQL]** → Both enforce `CHECK` since MariaDB 10.2 and MySQL 8.0.16. The migration test inserts a violating row and expects a failure.

## Migration Plan

1. Deploy, then run `php artisan migrate`. It adds the three contact columns and creates `academic_periods`.
2. Run `php artisan lms:sync-permissions` to create "manage academic periods" and add it to the templates.
3. **Rollback:** `migrate:rollback` drops `academic_periods` and the contact columns. The permission stays until `lms:sync-permissions` runs on the earlier code, which removes it.

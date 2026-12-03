# Application architecture

How code is layered in this app. It implements section 9 of
`docs/reports/LMS final requirements specification.md`; `tests/Arch/LayeringTest.php`
enforces the dependency rules below.

## Request flow

```
Route / Middleware          routes/*.php, app/Http/Middleware
  -> Controller             HTTP orchestration only
       -> Form Request      input shape, normalization, field errors
       -> Policy            may this actor do this? (Gate::authorize)
       -> Action            one user intent; owns the transaction
            -> Domain rule  is the business condition satisfied?
            -> Eloquent     persistence, inside DB::transaction
            -> Event        a completed fact, dispatched after commit
       -> Response          redirect + flash, or Inertia page props
```

## Where each class goes

| Kind | Location | Rules |
| --- | --- | --- |
| Action (use case) | `app/Actions/<Area>/` | One class per user intent, named verb + noun (`RenameOrganization`, `EnrollLearner`). One public `handle()` with typed arguments (actor first), explicit return value. Owns `DB::transaction` and row locks. No `Request`, Inertia or `App\Http`. |
| Domain rule, calculator, value object | `app/Domain/<Area>/` | Pure business logic (`OrganizationNaming`, later `CourseCompletionCalculator`, `EnrollmentCapacityPolicy`). No HTTP, Inertia, session or queries where avoidable. Unit-testable without booting the app. |
| Domain exception | `app/Domain/<Area>/` | Extends `App\Domain\DomainException`; named for the unmet rule (`InvalidOrganizationName`), built through named constructors. The message is the user-facing English text (a translation key). |
| Event | `app/Events/<Area>/` | Past tense (`OrganizationRenamed`). Implements `ShouldDispatchAfterCommit`. Carries IDs and scalars, not models. |
| Authorization policy | `app/Policies/` | "May this actor do it?" only. Business conditions belong in the domain. |
| Form Request | `app/Http/Requests/<Area>/` | Input validation and normalization. Never trusts tenant IDs, roles or ownership from the browser; validates against tenant tables only through `OrganizationRules`. |
| Controller | `app/Http/Controllers/<Area>/` | Authorize, call one Action, choose the response. No `DB::`, no formulas, no mail, no multi-step writes. |
| Page data / DTO | `app/Data/` | Explicit props for Inertia pages (`UserOrganization`, `OrganizationPermissions`). Never serialize whole models. |
| HTTP response helpers | `app/Http/Responses/` | e.g. `DomainExceptionResponse`. |
| Cross-cutting helpers | `app/Support/` | Framework-level utilities with no business meaning (`RequestId`). No `App\Http`, no Inertia. |
| Model | `app/Models/` | Persistence, relationships, casts. Not a home for workflows. A model whose table has `organization_id` uses `BelongsToOrganization`. |

New files in `app/Actions`, `app/Domain` and `app/Support` declare `strict_types=1`.

## Shared building blocks

- **Correlation ID** — `App\Http\Middleware\AssignRequestId` (global, first in the stack)
  accepts a well-formed `X-Request-Id` or generates a UUIDv7, stores it in Laravel
  `Context` as `request_id` (so it appears on every log line and travels to queued jobs)
  and echoes it on the response. Read it with `App\Support\RequestId::current()`.
- **Domain conflicts** — throw a subclass of `App\Domain\DomainException` from a domain
  rule or Action. `bootstrap/app.php` maps it through
  `App\Http\Responses\DomainExceptionResponse`: JSON clients get `409 {"message": ...}`,
  page requests are redirected back with an error toast. Controllers need no try/catch.
  Domain exceptions are expected outcomes and are not reported to the error log.

## Validation vs. policy vs. domain rule

- **Form Request**: is the input well formed? Produces field errors (422 / error bag).
- **Policy**: is this actor allowed? Produces 403.
- **Domain rule**: is the business condition met, whoever asks and by whatever channel
  (HTTP, job, import, console)? Produces a `DomainException`. The Action always enforces
  it; a Form Request may additionally call the same rule to give a field-level error.

## Transactions and events

- The Action opens the transaction; controllers never do.
- Lock the rows you read-then-write (`lockForUpdate`) inside the transaction.
- Events and jobs that depend on written rows dispatch after commit
  (`ShouldDispatchAfterCommit` / `->afterCommit()`), so an outer rollback discards them.
- Back every invariant with a database constraint as well as application code.

## Worked example: rename an organization

`PATCH {organization}/settings/organization` (`organization.settings.update`)

| Layer | File |
| --- | --- |
| Route + middleware | `routes/organization.php` (`auth`, `ResolveOrganization`), `AssignRequestId` |
| Controller | `app/Http/Controllers/Organizations/OrganizationController.php` → `update()` |
| Form Request | `app/Http/Requests/Organizations/SaveOrganizationRequest.php` |
| Policy | `app/Policies/OrganizationPolicy.php` → `update()` |
| Action | `app/Actions/Organizations/RenameOrganization.php` |
| Domain rule | `app/Domain/Organizations/OrganizationNaming.php`, `InvalidOrganizationName.php` |
| Persistence | `app/Models/Organization.php` (row lock + update in a transaction; the slug never changes) |
| Event | `app/Events/Organizations/OrganizationRenamed.php` (after commit) |
| Conflict mapping | `app/Http/Responses/DomainExceptionResponse.php`, `bootstrap/app.php` |
| Tests | `tests/Unit/Domain/Organizations/OrganizationNamingTest.php`, `tests/Feature/Organizations/RenameOrganizationActionTest.php`, `tests/Feature/Organizations/RenameOrganizationHttpTest.php`, `tests/Feature/RequestIdTest.php` |

The domain rule: a new organization's address is derived from its name, so a name must
yield a non-empty slug. The slug is chosen once (`OrganizationSlugs`) and never changes.

## Organizations and tenant isolation

One database holds every organization; each organization-owned row carries
`organization_id` (TEN-01). The kernel lives in `app/Support/Tenancy` and is enforced by
the isolation suite (`tests/Feature/Tenancy`, `tests/Arch/TenancyTest.php`, Pest group
`isolation`), which CI runs as its own release-gate step.

### Addresses and the current organization

- Every organization page lives under `/{organization}/` in `routes/organization.php`,
  with the `auth` and `ResolveOrganization` middleware. Organizations route by `slug`;
  everything else routes by a `public_id` ULID, never the numeric id (TEN-11).
- `ResolveOrganization` runs before route-model binding. It answers **404** to anyone
  who is not an active member (unknown, deleted, outsider and suspended member alike),
  renders "organization not available" with 403 for a suspended or archived
  organization, then selects the organization in `CurrentOrganization`, sets the URL
  default, records it as the person's last organization, and clears it when the
  request ends. Membership is read from the database on every request (TEN-09).
- `CurrentOrganization` is a scoped binding: empty at the start of each request and
  job. `get()` and `id()` throw `NoOrganizationSelected` when it is empty. Outside
  Support, Http, Jobs and the service provider, code receives the organization as an
  argument instead of reading it.

### Organization-owned models

```php
use App\Support\Tenancy\BelongsToOrganization;

class Branch extends Model
{
    use BelongsToOrganization, HasPublicId;
}
```

The trait adds `OrganizationScope` (every query is confined to the current organization
and **throws** when none is selected), fills `organization_id` on create, and throws
`OrganizationMismatch` when a row of another organization is saved, moved or deleted.

The table needs a unique `(organization_id, id)` key so children can point at it with a
composite foreign key; the database then refuses a reference into another organization
(TEN-06):

```php
$table->foreignId('organization_id')->constrained()->restrictOnDelete();
$table->foreignForOrganization('branch_id', 'branches');
$table->unique(['organization_id', 'id']);
```

A new table without `organization_id` must be added to `config('tenancy.global_tables')`,
or the schema test fails and names it.

### Console commands, seeders and tests

There is no request to select an organization, so select one explicitly:

```php
app(CurrentOrganization::class)->runAs($organization, fn () => /* ... */);
```

In Pest tests, `withinOrganization($organization, fn () => ...)` does the same. Factories
for organization-owned models (`CreatesAcrossOrganizations`) write rows for whichever
organization the test names.

### Working across organizations

`Tenancy::acrossOrganizations(fn () => ...)` lifts the scope inside the callback. It is the
only way to do so, and only the classes on `TENANCY_BYPASS_ALLOWED` in
`tests/Arch/TenancyTest.php` may call it:

| Class | Why |
| --- | --- |
| `UserOrganizations` | a person's active memberships, for the switcher and the landing choice |
| `InvitationCodes` | an invitation found by code or invited email before an organization is chosen; the daily cleanup |
| `DemoUserSeeder` | console seeding of the demo organizations |
| `Database\Factories\Concerns` | test factories |

Use it only when the work is genuinely about more than one organization and there is no
request selecting one. Put the query in one small class in `app/Support/Tenancy`, add it
to the allow-list with a reason, and give it a test. `withoutGlobalScope(s)` is never
used.

### Queued jobs

Every class in `app/Jobs` implements exactly one contract (an architecture test checks). For
example, a job that works on one organization's data:

```php
final class RecalculateProgress implements OrganizationScopedJob, ShouldQueue
{
    use Dispatchable, Queueable, RunsWithOrganization;

    public function __construct(public string $enrollmentId)
    {
        $this->captureOrganization(); // throws when none is selected
    }
}
```

`RunsWithOrganization` adds the `RestoreOrganizationContext` job middleware, which
selects the captured organization on the worker and clears it afterwards. A job that
touches no organization data (such as `SendOtpSms`) implements `RunsWithoutOrganization`.

### Keys, files and validation

- Cache, lock and rate-limit keys for organization data: `OrganizationKeys::cache()`,
  `lock()` and `rateLimit()` (`org:{public_id}:{kind}:{name}`) (TEN-08).
- Stored files: `OrganizationKeys::storagePath('evidence', 'pdf')` gives
  `organizations/{public_id}/evidence/{ulid}.pdf`; file names are always generated.
- Validation against a tenant table: `OrganizationRules::exists('branches')` (by
  `public_id`) and `OrganizationRules::unique('branches', 'code')`. A source scan fails
  on `Rule::exists`, `Rule::unique`, `exists:`/`unique:` strings or `DB::table()` naming
  a tenant table anywhere else.

### Adding an organization route

Put it in `routes/organization.php`. If it introduces a new route parameter, add an
entry to `routeParameterFixtures()` in `tests/Feature/Tenancy/RouteIsolationTest.php`;
the sweep fails and names the route until you do. The sweep then checks that another
organization's address and another organization's records answer 404, and the props
test checks that its page shows nothing of another organization.

## Tests

- `tests/Unit/Domain/**` — domain rules on the plain PHPUnit test case (no app boot, no DB).
- `tests/Feature/<Area>/<Action>ActionTest.php` — the Action called directly: result,
  database state, event payload, after-commit and rollback behaviour.
- `tests/Feature/<Area>/<Action>HttpTest.php` — the route: allowed, forbidden (wrong role
  and non-member), validation errors, domain conflict, flash/redirect; for pages, the
  component and the exact set of prop keys.
- `tests/Feature/Tenancy/**` — the isolation suite (group `isolation`, a CI release gate).
- `tests/Arch/**` — layering and tenancy rules. Do not add ignore entries to get a new class through.

## Checklist for adding a feature

1. **Migration** — columns, foreign keys, unique indexes, non-null and check constraints;
   `organization_id`, `(organization_id, id)` unique and composite foreign keys for
   organization data.
2. **Model** — relationships, casts, factory; `BelongsToOrganization` for organization
   data. No workflow logic.
3. **Domain rule** in `app/Domain/<Area>/` with a unit test; a `DomainException` subclass
   for each way it can fail.
4. **Action** in `app/Actions/<Area>/` with a feature test that calls it without HTTP:
   transaction, locks, event dispatched after commit.
5. **Policy** method with tests for each role, including the denied case.
6. **Form Request** and a thin **controller** method: authorize → call the Action → respond.
7. **Route** under `{organization}` with the right middleware, plus an isolation fixture for
   any new parameter; HTTP feature test (allowed, denied, non-member 404, invalid, conflict).
8. **Page** — explicit props only (`app/Data` for anything non-trivial); assert prop keys.
9. **Audit event** — record who did what to which record (audit log arrives in Phase 1;
   until then the domain event is the hook).
10. Run `vendor/bin/pint`, `vendor/bin/phpstan analyse` and `php artisan test`.

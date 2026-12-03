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
| Action (use case) | `app/Actions/<Area>/` | One class per user intent, named verb + noun (`RenameTeam`, `EnrollLearner`). One public `handle()` with typed arguments (actor first), explicit return value. Owns `DB::transaction` and row locks. No `Request`, Inertia or `App\Http`. |
| Domain rule, calculator, value object | `app/Domain/<Area>/` | Pure business logic (`TeamNaming`, later `CourseCompletionCalculator`, `EnrollmentCapacityPolicy`). No HTTP, Inertia, session or queries where avoidable. Unit-testable without booting the app. |
| Domain exception | `app/Domain/<Area>/` | Extends `App\Domain\DomainException`; named for the unmet rule (`InvalidTeamName`), built through named constructors. The message is the user-facing English text (a translation key). |
| Event | `app/Events/<Area>/` | Past tense (`TeamRenamed`). Implements `ShouldDispatchAfterCommit`. Carries IDs and scalars, not models. |
| Authorization policy | `app/Policies/` | "May this actor do it?" only. Business conditions belong in the domain. |
| Form Request | `app/Http/Requests/<Area>/` | Input validation and normalization. Never trusts tenant IDs, roles or ownership from the browser. |
| Controller | `app/Http/Controllers/<Area>/` | Authorize, call one Action, choose the response. No `DB::`, no formulas, no mail, no multi-step writes. |
| Page data / DTO | `app/Data/` | Explicit props for Inertia pages (`UserTeam`, `TeamPermissions`). Never serialize whole models. |
| HTTP response helpers | `app/Http/Responses/` | e.g. `DomainExceptionResponse`. |
| Cross-cutting helpers | `app/Support/` | Framework-level utilities with no business meaning (`RequestId`). No `App\Http`, no Inertia. |
| Model | `app/Models/` | Persistence, relationships, casts. Not a home for workflows. |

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

## Worked example: rename a team

`PATCH settings/teams/{team}` (`teams.update`)

| Layer | File |
| --- | --- |
| Route + middleware | `routes/settings.php` (`auth`, `verified`, `EnsureTeamMembership`), `AssignRequestId` |
| Controller | `app/Http/Controllers/Teams/TeamController.php` → `update()` |
| Form Request | `app/Http/Requests/Teams/SaveTeamRequest.php` |
| Policy | `app/Policies/TeamPolicy.php` → `update()` |
| Action | `app/Actions/Teams/RenameTeam.php` |
| Domain rule | `app/Domain/Teams/TeamNaming.php`, `InvalidTeamName.php` |
| Persistence | `app/Models/Team.php` (row lock + update in a transaction) |
| Event | `app/Events/Teams/TeamRenamed.php` (after commit) |
| Conflict mapping | `app/Http/Responses/DomainExceptionResponse.php`, `bootstrap/app.php` |
| Tests | `tests/Unit/Domain/Teams/TeamNamingTest.php`, `tests/Feature/Teams/RenameTeamActionTest.php`, `tests/Feature/Teams/RenameTeamHttpTest.php`, `tests/Feature/RequestIdTest.php` |

The domain rule: a team is addressed by its slug, so a name must yield a non-empty slug.

## Tests

- `tests/Unit/Domain/**` — domain rules on the plain PHPUnit test case (no app boot, no DB).
- `tests/Feature/<Area>/<Action>ActionTest.php` — the Action called directly: result,
  database state, event payload, after-commit and rollback behaviour.
- `tests/Feature/<Area>/<Action>HttpTest.php` — the route: allowed, forbidden (wrong role
  and non-member), validation errors, domain conflict, flash/redirect; for pages, the
  component and the exact set of prop keys.
- `tests/Arch/**` — layering rules. Do not add ignore entries to get a new class through.

## Checklist for adding a feature

1. **Migration** — columns, foreign keys, unique indexes, non-null and check constraints.
2. **Model** — relationships, casts, factory. No workflow logic.
3. **Domain rule** in `app/Domain/<Area>/` with a unit test; a `DomainException` subclass
   for each way it can fail.
4. **Action** in `app/Actions/<Area>/` with a feature test that calls it without HTTP:
   transaction, locks, event dispatched after commit.
5. **Policy** method with tests for each role, including the denied case.
6. **Form Request** and a thin **controller** method: authorize → call the Action → respond.
7. **Route** with the right middleware; HTTP feature test (allowed, denied, invalid, conflict).
8. **Page** — explicit props only (`app/Data` for anything non-trivial); assert prop keys.
9. **Audit event** — record who did what to which record (audit log arrives in Phase 1;
   until then the domain event is the hook).
10. Run `vendor/bin/pint`, `vendor/bin/phpstan analyse` and `php artisan test`.

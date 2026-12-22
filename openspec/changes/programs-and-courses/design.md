# Design

## Context

See proposal.md for the motivation. What shapes the approach:

- This is the first curriculum data. Later sub-tasks hang off these tables: modules and lessons (2.2) off `courses`, versions and lifecycle (2.4) off `courses` and `programs`, batches (3.1) off both, competency mapping (4.7) off outcomes.
- The tenancy kernel requires every new table to carry `organization_id`, a unique `(organization_id, id)` key, composite foreign keys to other organization tables (`foreignForOrganization`), and a model using `BelongsToOrganization`. The isolation suite fails otherwise.
- People are referenced by `users.id` everywhere today (`media_files.uploaded_by`, `invitations.invited_by`, `support_grants.requested_by`). Whether a person may act is always decided by `Access`, which checks for an active membership first.
- Roles apply to the whole organization; branch, course and batch scopes (ROL-04) are not built.
- `AuditChanges` refuses values longer than 1,000 characters.
- The `accounts-and-authentication` change (Phase 1.3) is being built in parallel. Decision 14 lists where the two meet.

## Goals / Non-Goals

**Goals:**

- Course and program records that later sub-tasks can extend without reshaping: a status column, outcome rows with identity, ordered program courses.
- Record-level rules (owner, instructor) expressed in policies, on top of organization-wide permissions.
- Every list a form needs (members, courses, tags, categories) comes from the current organization only.

**Non-Goals:**

- Evaluating prerequisites, sequencing or completion.
- Edit-conflict detection. The `version` column for optimistic locking arrives with 2.4.
- A general tagging or taxonomy service beyond what courses need now.

## Decisions

### 1. Tables

All ten are organization-owned, with `organization_id`, the `(organization_id, id)` key and composite foreign keys.

| Table | Columns beyond keys and timestamps | Unique within the organization |
| --- | --- | --- |
| `courses` | `public_id`, `title`, `code`, `description`, `level`, `language`, `duration_minutes`, `status`, `course_category_id` (nullable), `owner_id` → `users` | `code` |
| `course_outcomes` | `public_id`, `course_id`, `position`, `statement` | none; `position` is rewritten on save |
| `course_categories` | `public_id`, `name` | `name` |
| `tags` | `name` | `name` |
| `course_tags` | `course_id`, `tag_id` | `(course_id, tag_id)` |
| `course_prerequisites` | `course_id`, `prerequisite_id` → `courses` | `(course_id, prerequisite_id)`; check `course_id <> prerequisite_id` |
| `course_instructors` | `course_id`, `user_id` → `users` | `(course_id, user_id)` |
| `programs` | `public_id`, `title`, `code`, `description`, `status`, `sequencing`, `electives_required`, `owner_id` → `users` | `code` |
| `program_outcomes` | `public_id`, `program_id`, `position`, `statement` | none; `position` is rewritten on save |
| `program_courses` | `program_id`, `course_id`, `position`, `required` | `(program_id, course_id)` |

- The default collations compare without case, so the unique keys on `code` and `name` also refuse "wld-101" next to "WLD-101", as `academic_periods.name` does. Requests trim the value first.
- `status` is a string cast to `CourseStatus` and `ProgramStatus`, each with the single case `draft`. Sub-task 2.4 adds cases and transitions.
- Composite foreign keys restrict on delete, so Actions delete children explicitly inside their transaction.
- Link tables have an `id` and a model (`Pivot` with `BelongsToOrganization`, like `Membership`), because the schema test asks every table with `organization_id` to have the key and every model on such a table to use the trait.

`tags` is not named `course_tags` because resources (RES-02) will reuse it with their own link table.

### 2. People are referenced by user, and eligibility is checked when saving

`owner_id` and `course_instructors.user_id` point at `users`, following the existing columns. `owner_id` restricts on delete; instructor rows cascade.

- **When saving**, the Action checks eligibility through a new `MemberRoles::activeMembersHolding(Organization, Permission ...)`: the owner must be an active member holding "author courses" or "manage courses" (for a program, "manage programs"); an instructor must be an active member holding "view courses". The same method builds the pickers.
- **When reading**, page data joins active memberships. An owner who is no longer an active member is shown as "no current owner"; a former instructor is not listed. Nothing is rewritten when a member is removed or suspended, so `RemoveMember` and `SuspendMember` are untouched. `Access` already refuses the former member everything.

Alternative considered: a composite foreign key to `organization_memberships (organization_id, user_id)`, so the database guarantees membership. Rejected: removing a member would then fail on the foreign key, or need the membership Actions and their spec changed, and a suspended member would still satisfy it. The rule that matters ("active, with the permission") cannot be a foreign key either way.

### 3. Outcomes keep their identity

The form sends outcomes as a list of `{ id?, statement }`. The Action updates rows whose `id` it receives, inserts rows without one, deletes rows that are missing and rewrites `position` from the list order. Limits: 30 outcomes, 500 characters each. Programs use the same shape.

Alternative considered: a JSON column. Rejected because competency mapping (4.7) needs to point at one outcome.

### 4. Level, language and duration

- **Level** is optional free text up to 60 characters ("Level 2", "Beginner"). The form suggests levels the organization already uses. Qualification frameworks (Phase 9) bring controlled levels; a fixed list now would be wrong for half the organizations.
- **Language** is a key of a new `lms.course_languages` list in `config/lms.php` (English, Bangla, Arabic, Hindi, Urdu, Malay, Korean, Japanese to start), separate from the interface languages: a center may teach in a language the interface does not ship. The default is the organization's default language when it is on the list, else English.
- **Duration** is stored as whole minutes. The form takes hours and minutes.

### 5. Tags

`SyncCourseTags`, used by the create and update Actions, trims each label, finds existing tags of the organization without regard to case, creates the missing ones and rewrites the course's links. Limits: 10 tags, 40 characters each. Suggestions are the tags at least one course uses, so unused tags need no clean-up job.

### 6. Prerequisite graph

`App\Domain\Courses\PrerequisiteGraph` works on plain ids: given the organization's links and the proposed set for one course, it answers whether a cycle would result. The Action reads the organization's `course_prerequisites` rows with a row lock inside its transaction, so two simultaneous edits cannot each pass the check and close a cycle together. Limit: 20 prerequisites per course. A violation is `CircularPrerequisites`, shown on the field.

### 7. Course Actions

In `app/Actions/Courses`, each in one transaction, each recording one audit entry:

- `CreateCourse::handle(User $actor, Organization $organization, CourseData $data): Course`
- `UpdateCourse::handle(User $actor, Organization $organization, Course $course, CourseData $data): Course`. It locks the course row. A save that changes nothing records nothing.
- `DeleteCourse::handle(User $actor, Organization $organization, Course $course): void`. It refuses with `CourseInUse` while a program contains the course or another course requires it; the message names up to three of them. It then deletes the course's outcomes, tag links, instructors and own prerequisite links, then the course.
- `CreateCourseCategory`, `RenameCourseCategory`, `DeleteCourseCategory`. Deleting clears the category from its courses first.

Domain exceptions in `App\Domain\Courses`: `CourseCodeTaken`, `CategoryNameTaken`, `CircularPrerequisites`, `IneligibleCourseOwner`, `IneligibleInstructor`, `CourseInUse`. A unique-key race on `code` or `name` is translated to the matching exception, as `PeriodRecords::translatingNameRace` does.

Which fields an actor may change is a policy question (decision 9), settled before the Action is called. The Action enforces what is true whoever asks: eligibility, uniqueness, the graph, and "in use".

The checks and writes shared by create and update live in `App\Support\Courses\CourseRecords` (and `App\Support\Programs\ProgramRecords`), not beside the Actions: the audit architecture test asks every class under `app/Actions` that writes to record an entry itself, and these helpers leave that to the calling Action. `CourseData::$instructors` is nullable: null keeps the current instructors, for an editor who may not change them.

### 8. Programs

- `App\Domain\Programs\ProgramComposition` holds the rules on plain values: at least one course, no course twice, `electives_required` between 0 and the number of electives.
- `sequencing` casts to `ProgramSequencing` (`any_order`, `in_order`).
- `CreateProgram`, `UpdateProgram`, `DeleteProgram` in `app/Actions/Programs`. The update rewrites `program_courses` from the submitted list (order, required flag). Deleting a program deletes its outcomes and course links; courses are untouched.
- Exceptions: `ProgramCodeTaken`, `InvalidProgramComposition`, `IneligibleProgramOwner`.

Program and course codes are separate namespaces: `programs.code` and `courses.code` each have their own unique key.

### 9. Authorization

New `PermissionGroup::Curriculum` and four `Permission` cases, none separate, none viewable under a support grant:

| Permission | Key | Templates |
| --- | --- | --- |
| View courses | `course:view` | owner, administrator, training manager, teacher, assessor |
| Author courses | `course:author` | owner, administrator, training manager, teacher |
| Manage courses | `course:manage` | owner, administrator, training manager |
| Manage programs | `program:manage` | owner, administrator, training manager |

`CoursePolicy`, through `Access::allows()`:

| Ability | Allowed when |
| --- | --- |
| `viewAny`, `view` | `course:view` |
| `create` | `course:author` or `course:manage` |
| `update` | `course:manage`; or `course:author` and the person owns or instructs the course |
| `assignInstructors` | `course:manage`; or `course:author` and the person owns the course |
| `assignOwner` | `course:manage` |
| `delete` | `course:manage`; or `course:author` and the person owns the course |
| `manageCategories` | `course:manage` |

The controller checks `update` first. If the submitted owner or instructors differ from the stored ones it also checks `assignOwner` or `assignInstructors`, and answers 403 when that fails. On create, naming an owner other than yourself needs `assignOwner`.

`ProgramPolicy`: `viewAny` and `view` need `course:view`; everything else needs `program:manage`.

Assessors get "view courses" because they will mark work in courses they do not author. Whether every teacher should see every colleague's draft is a product call the owner can change at review; role scopes (ROL-04) are the place to narrow it later.

### 10. Routes

All inside the `{organization}` group of `routes/organization.php`. `{course}`, `{category}` and `{program}` bind by public identifier within the organization.

| Route | Name |
| --- | --- |
| `GET courses` | `organization.courses.index` |
| `GET courses/create`, `POST courses` | `organization.courses.create`, `.store` |
| `GET courses/{course}` | `organization.courses.show` |
| `GET courses/{course}/edit`, `PUT courses/{course}`, `DELETE courses/{course}` | `.edit`, `.update`, `.destroy` |
| `GET course-categories`, `POST course-categories` | `organization.course-categories.index`, `.store` |
| `PUT course-categories/{category}`, `DELETE course-categories/{category}` | `.update`, `.destroy` |
| `GET programs`, `GET programs/create`, `POST programs` | `organization.programs.index`, `.create`, `.store` |
| `GET programs/{program}`, `GET programs/{program}/edit`, `PUT programs/{program}`, `DELETE programs/{program}` | `.show`, `.edit`, `.update`, `.destroy` |

Three new parameters need entries in `routeParameterFixtures()`, and the fixture of `twoOrganizations()` gains a course, a category and a program on each side.

### 11. Page data

Explicit classes in `app/Data`: `CourseSummary` (list rows), `CourseDetails` (the course page), `CourseFormOptions` (categories, eligible owners, eligible instructors, other courses, tag and level suggestions, languages), `ProgramSummary`, `ProgramDetails`, `ProgramFormOptions`. People appear as public identifier and name only. Each course and program page carries a `can` prop with the policy answers for that record.

The course list is paginated at 25, like the users list, with `search`, `category` and `mine` in the query string.

The pickers send whole lists (eligible members, the organization's courses as identifier, code and title). That is fine for hundreds of rows; see Risks.

### 12. Audit

A new `AuditActionGroup::Curriculum` with `course.created`, `course.updated`, `course.deleted`, `course_category.created`, `course_category.renamed`, `course_category.deleted`, `program.created`, `program.updated`, `program.deleted`. `AuditSubject::for()` gains `Course` (label: code and title), `CourseCategory` and `Program`.

A new `App\Support\Audit\ListChanges` builds the entry from a before and an after snapshot (`CourseRecords::snapshot()`, `ProgramRecords::snapshot()`):

- scalar fields with before and after values (title, code, level, language, duration, category name, owner name, sequencing, electives required);
- lists as `added` and `removed` names (instructors, tags, prerequisite codes, program course codes, and the codes of a program's required courses);
- `description`, `outcomes` and a program's course order as the fixed word "changed", never their text.

Codes are recorded under `course_code` and `program_code`, added to `AuditChanges::SAFE`, because a key named `code` is redacted as a secret.

### 13. Frontend

- `resources/js/features/courses/` and `resources/js/features/programs/`: tables, forms, the outcome list editor (shared by both, in `features/courses/components` and imported by programs), the tag input, pickers and delete dialogs.
- Pages: `courses/index`, `courses/create`, `courses/show`, `courses/edit`, `courses/categories`, `programs/index`, `programs/create`, `programs/show`, `programs/edit`. Create and edit share one form component per area.
- A "Learning" section in the sidebar with Courses and Programs, shown to holders of `course:view`.
- Reordering outcomes and program courses uses "Move up" and "Move down" buttons, which work by keyboard and need no new dependency. Drag-to-reorder belongs to the course builder (2.2).
- Every field goes through `components/form/field.tsx`. The multi-select pickers reuse `components/form/combobox.tsx` where it fits.

### 14. Where this change meets Phase 1.3

No requirement of one change contradicts the other.

| Join | What to do |
| --- | --- |
| Phase 1.3 adds `Permission::requiresSecondFactor()`, a `match` without a default | The four curriculum permissions answer false. ACC-02 lists export, grade change, role assignment and credential revocation; none of these is one. |
| Phase 1.3 anonymizes an account on approved deletion and suspends its memberships; the user row stays | Nothing to do. A course or program owned by that account shows "no current owner" (decision 2), and `owner_id` never blocks the anonymization. |
| Phase 1.3 changes how tests act as a privileged user | The tests of this change use that helper for owners, administrators and training managers. |
| Phase 1.3 adds read-only "view as" visits | Nothing to do. Writes are refused by its own enforcement. |

Both changes add lines to `Permission`, `AuditAction`, `AuditSubject`, the language files, `routes/organization.php`, the sidebar and `docs/architecture.md`. Whichever merges second resolves the text overlap.

### 15. Demo data

`DemoUserSeeder` gives the demo training center two categories, three courses (one with a prerequisite, each with outcomes, owned by the demo teacher or training manager) and one program containing them. It uses `updateOrCreate` by code, like the periods it already seeds.

## Risks / Trade-offs

- [The change is large: ten tables, nine Actions, nine pages] → Tasks are ordered so that courses are complete and tested before programs start, and applying can pause between the two.
- [Pickers send every eligible member and every course of the organization] → Acceptable up to a few hundred of each. A search endpoint replaces them when an organization outgrows it; the form components take options as props, so the switch is local.
- [A course can be left with an owner who is no longer an active member] → The page says so and any holder of "manage courses" names a new one. The list gets a "needs an owner" marker.
- [`owner_id` restricts deleting a user who owns a course or program] → Accounts are no longer hard-deleted from the web (removed on main; Phase 1.3 anonymizes). Tests that delete users must not make them owners first.
- [Teachers see every colleague's draft] → Chosen for simplicity while roles are organization-wide; see decision 9.
- [Free-text levels drift ("Level 2", "level two")] → The form suggests existing values. Controlled levels come with qualification frameworks.

## Migration Plan

1. Deploy the migration (ten new tables; nothing existing changes).
2. Run `herd php artisan lms:sync-permissions`, as on every deploy, to create the four permissions and add them to their templates.

Rollback: revert the code, run `lms:sync-permissions` (it deletes the removed permissions), then drop the ten tables in reverse order. No other data depends on them.

## Open Questions

- Whether instructors should lose the right to edit course details once content exists. Decide with the course builder (2.2), when "details" and "content" become separate things.
- Whether the course list needs a branch filter. It waits for branch scopes (ROL-04).

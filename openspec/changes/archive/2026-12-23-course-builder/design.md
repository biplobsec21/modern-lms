# Design

## Context

See proposal.md for the motivation. What shapes the approach:

- `programs-and-courses` is merged. Its patterns apply here unchanged: organization-owned tables with composite foreign keys, link and child rows written through their own models, shared create and update logic in `App\Support\Courses`, `ListChanges` for audit entries with long text, and `CoursePolicy` for record rules.
- The audit architecture test asks every class under `app/Actions` that writes to record an entry itself.
- Editing a course's details is already decided by `CoursePolicy::update()`: holders of "manage courses", and authors who own or instruct the course.
- The project has no drag-and-drop library, and A11Y-05 requires a non-drag alternative for every drag interaction.
- The `accounts-and-authentication` change (Phase 1.3) is being built in parallel. This change adds no permission and touches none of its code.

## Goals / Non-Goals

**Goals:**

- A lesson record that later sub-tasks extend in place: rich text (2.3), resources (2.5), video (2.6), linked activities (Phases 3 and 4), versions (2.4).
- One way to change order, used by dragging and by the move buttons alike.
- An outline that cannot hold a lesson whose module belongs to another course, guaranteed by the database.

**Non-Goals:**

- Edit-conflict detection on lesson text. The `version` column arrives with 2.4. Only the order is protected against stale saves here.
- A separate table for activities. An activity is a lesson of an activity type; the record it will point at comes with its own phase.

## Decisions

### 1. Tables

| Table | Columns beyond keys and timestamps | Keys |
| --- | --- | --- |
| `course_modules` | `public_id`, `course_id`, `position`, `title`, `summary` | unique `(organization_id, id)`; unique `(course_id, id)`; composite foreign key to `courses` |
| `lessons` | `public_id`, `course_id`, `course_module_id`, `position`, `title`, `type`, `estimated_minutes`, `objectives` (JSON list), `body`, `instructor_guidance`, `url` | unique `(organization_id, id)`; composite foreign keys to `courses` and to `course_modules` on `(organization_id, …)`; a further foreign key `(course_id, course_module_id)` → `course_modules (course_id, id)` |

- The last key is what stops a lesson sitting in a module of another course: a row whose `course_id` and module disagree cannot be stored.
- `lessons.course_id` repeats what the module already says. It is kept because every later query asks "the lessons of this course", and because the key above needs it.
- `position` is a small integer, rewritten on every reorder. It is not unique in the database: a unique key would make each reorder a two-step dance, and the reorder Action rewrites every position inside one transaction.
- `objectives` is a JSON list of up to five strings. Nothing needs to point at one lesson objective, unlike course outcomes, which competencies will map to.
- `type` casts to `App\Enums\LessonType`.

### 2. Lesson types

`LessonType` has eight cases: `text`, `video`, `reading`, `external_link`, `live_session`, `quiz`, `assignment`, `practical`. Its methods are `match` expressions without a default: `label()`, and `isActivity()`, true for the last four.

An activity lesson is an ordinary row. Until its phase links a session, quiz, assignment or practical, the lesson page shows a "not set up yet" notice built from the type. Changing a lesson's type is unrestricted for now, because nothing is linked yet; the phase that links an activity adds the rule that stops a linked lesson changing type.

`url` is kept only for `external_link`: the Action clears it for every other type. It must start with `http://` or `https://`. Video addresses are not stored here; sub-task 2.6 owns their validation and embedding.

### 3. Outline rules

`App\Domain\Courses\OutlineRules`, on plain values:

- limits: 50 modules in a course, 100 lessons in a module, 5 objectives of up to 300 characters each;
- `assertCompleteOrder()`: a submitted order must name every current module once and every current lesson once, and nothing else. Any difference is `OutlineChanged`, whose message asks the editor to reload.

Exceptions in `App\Domain\Courses`: `OutlineLimitExceeded`, `OutlineChanged`, `InvalidLessonLink`. A full course or module is not about one field, so those refusals reach the editor as a message, not as a field error.

### 4. Actions

In `app/Actions/CourseOutline`, each in one transaction, each recording one entry. Every one locks the course row first, so the course is the lock for its outline and two editors cannot interleave writes.

- `CreateModule`, `UpdateModule`, `DeleteModule`. Deleting removes the module's lessons, then closes the gap in the remaining positions.
- `CreateLesson`, `UpdateLesson`, `DeleteLesson`.
- `ReorderOutline::handle(User $actor, Organization $organization, Course $course, array $order)`, where `$order` is a list of `{ module, lessons: [...] }` by public identifier. It checks `assertCompleteOrder()`, rewrites module positions, lesson positions and each lesson's module, and records one entry. An order equal to the stored one records nothing.

Shared checks and writes (next position, closing gaps, lesson attributes by type) live in `App\Support\Courses\OutlineRecords`, for the reason given in the `programs-and-courses` design.

`DeleteCourse` gains two lines: it deletes the course's lessons and modules before the course.

### 5. Authorization

No new permission and no new policy. Controllers authorize against `CoursePolicy`:

- `view` for the lesson page and the outline on the course page;
- `update` for the builder page and every write.

`{module}` and `{lesson}` bind by public identifier within the organization. The controller then answers 404 unless the record's `course_id` is the course in the address.

### 6. Routes

All inside the `{organization}` group, under the course:

| Route | Name |
| --- | --- |
| `GET courses/{course}/outline` | `organization.courses.outline.edit` |
| `PUT courses/{course}/outline` | `organization.courses.outline.update` |
| `POST courses/{course}/modules` | `organization.courses.modules.store` |
| `PUT`, `DELETE courses/{course}/modules/{module}` | `.modules.update`, `.modules.destroy` |
| `GET courses/{course}/modules/{module}/lessons/create` | `organization.courses.lessons.create` |
| `POST courses/{course}/modules/{module}/lessons` | `.lessons.store` |
| `GET courses/{course}/lessons/{lesson}` | `.lessons.show` |
| `GET courses/{course}/lessons/{lesson}/edit`, `PUT`, `DELETE courses/{course}/lessons/{lesson}` | `.lessons.edit`, `.lessons.update`, `.lessons.destroy` |

Two new parameters, `module` and `lesson`, need entries in `routeParameterFixtures()`, and each side of `twoOrganizations()` gains a module and a lesson in its course.

### 7. Page data

- `App\Data\CourseOutline::for(Course)`: modules in order, each with its lessons (identifier, title, type value and label, estimated minutes), plus the lesson count and total minutes. Used by the course page and the builder.
- `App\Data\LessonDetails::from(Lesson)`: the lesson page and the edit form.
- Types are sent as `{ value, label }`, so the frontend can choose an icon by value. The lesson form gets the list of types and the limits, so the limits are not repeated in TypeScript.

### 8. Dragging and its alternative

- **Library.** `@dnd-kit/react` with `@dnd-kit/helpers`. Two packages they bring along are imported directly and are therefore declared as well: `@dnd-kit/dom` (the accessibility plugin) and `@dnd-kit/abstract` (collision priority). Its sortable hook supports groups, which is what moving a lesson between modules needs, and it ships an accessibility plugin whose announcements can be translated. Native HTML drag-and-drop was rejected: it has no keyboard support and behaves poorly on touch screens.
- **One path for every move.** The builder keeps the outline in state. A drop, a "Move up", a "Move down" and a "Move to module" each produce a new outline in state and send the whole order with `PUT …/outline`. On a refusal the state returns to what the server holds and the message is shown.
- **Saves are queued.** A move made while a save is in flight is kept and sent as the newest whole order when that save finishes. A failed save shows a message and returns to the stored order.
- **The non-drag controls** are real buttons on every module and lesson row, with accessible names that include the item's title. "Move to module" is a menu of the other modules. After a move, focus stays on the moved row and a live region announces the new position.
- Dragging is an enhancement: with the library removed, the buttons alone still do everything.

### 9. Frontend

- `resources/js/features/course-outline/`: the outline card (read-only), the builder with its rows, module form dialog, lesson form, delete dialogs, and the type icon map.
- Pages: `courses/outline` (builder), `courses/lessons/create`, `courses/lessons/edit`, `courses/lessons/show`. The course page gains the outline card and, for editors, an "Edit outline" action.
- Objectives reuse `components/form/outcome-list-editor.tsx`, which gained optional wording and error-key props.
- The module dialog has no trigger of its own, so the control that opened it is passed in and focus returns there when it closes (A11Y-13).
- Every field goes through `components/form/field.tsx`.

### 10. Audit

Seven cases in `AuditActionGroup::Curriculum`: `course_module.created`, `course_module.updated`, `course_module.deleted`, `lesson.created`, `lesson.updated`, `lesson.deleted`, `course.outline_reordered`. `AuditSubject::for()` gains `CourseModule` and `Lesson`; each entry carries the course's code in its metadata.

- Edits use `ListChanges`: title, type, estimated minutes and address as before and after; summary, body, guidance and objectives only as "changed".
- A module deletion records how many lessons went with it.
- A reorder records, in metadata, the modules whose position changed and, for each lesson that changed module, the module it left and the one it joined, by title.

### 11. Where this change meets Phase 1.3

Nothing new. Both changes add lines to `AuditAction`, the language files, `routes/organization.php` and `docs/architecture.md`; whichever merges second resolves the text overlap. No permission is added, so `Permission::requiresSecondFactor()` is untouched.

### 12. Demo data

`DemoUserSeeder` gives each demo course two or three modules with a few lessons of mixed types, reset on a re-run like the rest of the demo curriculum.

## Risks / Trade-offs

- [A new dependency for dragging] → Two packages from one maintained project, used on one page. The move buttons do not depend on it, so removing it later costs only the drag gesture.
- [Lesson text can be overwritten by a second editor] → Accepted until 2.4 adds versions. The order, which is the part two people most easily collide on, is protected by the completeness check.
- [Activity lessons look unfinished] → They say so on their page. The alternative, hiding four of the eight types until their phases, would make teachers rebuild outlines later.
- [A whole-outline save for every move is chatty] → An outline is at most 50 modules of 100 lessons; the payload is identifiers only. Batching moves would save requests and lose the simple "what you see is what is stored" rule.
- [Deleting a module deletes its lessons] → The confirmation states the count, and courses are drafts. Recoverable deletion belongs with versions in 2.4.

## Migration Plan

1. Install the two frontend packages and commit the lock file.
2. Deploy the migration (two new tables; nothing existing changes).

Rollback: revert the code and drop `lessons`, then `course_modules`. No other data depends on them.

## Open Questions

- Whether a lesson may sit directly in a course without a module. Not offered now; a one-module course covers it. Revisit if templates (2.7) need flat courses.
- Whether instructors should keep the right to delete modules. Decide with the lifecycle (2.4), when published content gains protection.

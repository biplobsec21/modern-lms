# Tasks

## 1. Schema, models and rules

- [x] 1.1 Add the migration for `course_modules` and `lessons` (design decision 1), the `CourseModule` and `Lesson` models with relationships and factories, the `LessonType` enum (design decision 2), and `modules()` and `lessons()` on `Course`.
  Verify:
  - `herd php artisan migrate` runs on `dev_lms`, and `migrate:rollback --step=1` then `migrate` runs clean;
  - `herd php artisan test tests/Feature/Tenancy/SchemaIsolationTest.php` passes;
  - a test finds the database refusing a lesson whose module belongs to another course, and one whose course belongs to another organization;
  - a unit test finds exactly four activity types and a label for every type in both language files.
- [x] 1.2 Add `App\Domain\Courses\OutlineRules` with `OutlineLimitExceeded`, `OutlineChanged` and `InvalidLessonLink` (design decision 3).
  Verify with `tests/Unit/Domain/Courses/OutlineRulesTest.php`:
  - an order missing a lesson, naming an unknown lesson, naming a lesson twice or missing a module is each `OutlineChanged`;
  - the current order and any permutation of it are accepted, including a lesson moved to another module;
  - the limits of 50 modules, 100 lessons and 5 objectives are enforced;
  - `http://` and `https://` addresses are accepted, and `javascript:`, `data:` and a bare word are refused.

## 2. Actions

- [x] 2.1 Add the seven `AuditAction` cases with labels in both language files and the `CourseModule` and `Lesson` mappings in `AuditSubject::for()` (design decision 10). Add `App\Support\Courses\OutlineRecords`, `CreateModule`, `UpdateModule` and `DeleteModule`.
  Verify with `tests/Feature/CourseOutline/ModuleActionsTest.php`:
  - scenarios "Module added", "Too many modules" and "Module with lessons deleted" (the last with lessons made by the factory);
  - the remaining modules keep their order and have no gap in position after a deletion;
  - one entry per create, update and delete; the delete entry holds the number of lessons (scenario "Module deleted"); an update that changes nothing records none;
  - `herd php artisan test tests/Arch/AuditTest.php` passes without a new exception.
- [x] 2.2 Add `LessonData`, `CreateLesson`, `UpdateLesson` and `DeleteLesson`.
  Verify with `tests/Feature/CourseOutline/LessonActionsTest.php`:
  - scenarios "Lesson added", "Too many objectives", "Unknown type", "Link missing", "Unsafe address" and "Type changed";
  - a 101st lesson in a module is refused;
  - one `lesson.updated` entry matching scenario "Lesson edited": type before and after, body as "changed" without its text;
  - a save that changes nothing records no entry, and a failure inside the transaction leaves no row and no entry.
- [x] 2.3 Add `ReorderOutline`.
  Verify with `tests/Feature/CourseOutline/ReorderOutlineActionTest.php`:
  - scenarios "Lesson moved to another module", "Modules reordered", "Module of another course" and "Lesson deleted meanwhile";
  - one entry naming the lesson and the modules it left and joined (scenario "Outline reordered"); the same order again records none; a refused order records none (scenario "Refused order").
- [x] 2.4 Make `DeleteCourse` remove the course's lessons and modules.
  Verify with a new case in `tests/Feature/Courses/DeleteCourseActionTest.php` (scenario "Course deleted"), and that the existing cases still pass.

## 3. Routes and page data

- [x] 3.1 Add the form requests, `CourseOutlineController` (builder page, reorder, module writes), `LessonController`, `App\Data\CourseOutline` and `App\Data\LessonDetails`, and the routes of design decision 6. Add the outline to the course page's props. Add `module` and `lesson` to `routeParameterFixtures()` and a module and a lesson to each side of `twoOrganizations()`.
  Verify with `tests/Feature/CourseOutline/OutlineHttpTest.php` and `LessonHttpTest.php`:
  - each page returns its component and the exact set of prop keys;
  - scenarios "Module without a title", "Lesson without a title", "Activity lesson", "Assessor views a lesson", "Totals", "Learner refused", "Instructor edits a lesson", "Teacher edits a colleague's outline" and "Lesson of another course";
  - a stale order redirects back with the reload message;
  - `herd php artisan test --group=isolation` passes, including scenario "Another organization's lesson".

## 4. Pages

- [x] 4.1 Install `@dnd-kit/react` and `@dnd-kit/helpers`. Add the `course-outline` feature folder, the outline card on the course page, and the builder page with module rows, lesson rows, the module dialog, the delete dialogs, dragging and the move controls (design decisions 8 and 9), with en and bn strings. Regenerate the Wayfinder helpers.
  Verify:
  - `npm run check`, `npm run types:check` and `npm run build` pass;
  - in the browser as a teacher who owns a course: add two modules and three lessons, drag a lesson into the other module, drag a module to the top, reload and see the same order;
  - scenario "Keyboard only": with the keyboard alone, move a lesson down and then to another module; each move is announced and focus stays on that lesson's controls;
  - with a second tab that deleted a lesson, a move in the first tab shows the reload message and returns to the stored order.
- [x] 4.2 Add the pages `courses/lessons/create`, `courses/lessons/edit` and `courses/lessons/show` with the lesson form and the "not set up yet" notice for activity types.
  Verify:
  - `npm run check`, `npm run types:check` and `npm run build` pass;
  - in the browser: create one lesson of each of the eight types; the external link lesson asks for an address and opens it in a new tab from the lesson page; changing it to a text lesson removes the address;
  - as an assessor: the lesson page shows the guidance and no edit control; as a learner: the address is refused.

## 5. Demo data and documentation

- [x] 5.1 Extend `DemoUserSeeder` with modules and lessons for the demo courses (design decision 12).
  Verify:
  - `herd php artisan test tests/Feature/Demo` passes, with the curriculum case extended;
  - running the seeder twice leaves one copy of each record.
- [x] 5.2 Extend the "Curriculum" section of `docs/architecture.md` with the outline: the two tables and the key that ties a lesson's module to its course, the course row as the outline's lock, the completeness check on reorder, activity lessons as placeholders, and how a later sub-task attaches content to a lesson. Note `@dnd-kit` and the one-path rule in `docs/frontend-conventions.md`.
  Verify that every class and table the section names exists (`grep` each name).

## 6. Integration checks

- [x] 6.1 Run the checks for everything this change touched: `herd php artisan test tests/Feature/CourseOutline tests/Feature/Courses tests/Unit/Domain/Courses tests/Feature/Audit tests/Feature/Demo tests/Arch`, `herd php artisan test --group=isolation`, Pint and Larastan on the changed PHP files, `npm run check`, `npm run types:check` and `npm run build`. All pass.
- [x] 6.2 Run `openspec validate course-builder --strict` and confirm every scenario in both spec deltas is named by a task above.

## Workflow follow-up

- Archive the change and sync its specs after it is merged.

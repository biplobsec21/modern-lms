# Tasks

## 1. Schema and models

- [x] 1.1 Add the migration for the seven course tables (`course_categories`, `courses`, `course_outcomes`, `tags`, `course_tags`, `course_prerequisites`, `course_instructors`) as in design decision 1, with models (`Course`, `CourseOutcome`, `CourseCategory`, `Tag`, and `Pivot` models for the three link tables), the `CourseStatus` enum, relationships and factories.
  Verify:
  - `herd php artisan migrate` runs on `dev_lms`, and `migrate:rollback --step=1` then `migrate` runs clean;
  - `herd php artisan test tests/Feature/Tenancy/SchemaIsolationTest.php tests/Feature/Tenancy/CompositeForeignKeyTest.php` passes;
  - a test inserts a prerequisite link and a tag link that point into another organization and the database refuses both;
  - a test finds the same course code accepted in two organizations and refused twice in one, ignoring case.
- [x] 1.2 Add the migration for the three program tables (`programs`, `program_outcomes`, `program_courses`) with models, the `ProgramStatus` and `ProgramSequencing` enums, relationships and factories.
  Verify:
  - the migration runs both ways on `dev_lms`;
  - the two schema tests still pass;
  - a test finds a program course link into another organization refused by the database.

## 2. Permissions, audit catalogue and member lookup

- [x] 2.1 Add `PermissionGroup::Curriculum` and the four `Permission` cases of design decision 9, answering every `match`. Add labels to both language files and run `herd php artisan lms:sync-permissions`.
  Verify:
  - `herd php artisan test tests/Feature/Access/MatrixTest.php tests/Feature/Access/SyncPermissionsTest.php` passes;
  - a test finds each permission held by exactly the templates in the design table;
  - none of the four is in `Permission::supportViewSet()`.
- [x] 2.2 Add `AuditActionGroup::Curriculum`, the nine `AuditAction` cases of design decision 12 with labels in both language files, and the `Course`, `CourseCategory` and `Program` mappings in `AuditSubject::for()`.
  Verify:
  - none of the nine is a platform action;
  - `herd php artisan test tests/Feature/Audit` passes;
  - the audit page's action filter lists the new group.
- [x] 2.3 Add `MemberRoles::activeMembersHolding()` (design decision 2).
  Verify with a test in `tests/Feature/Access`:
  - it returns active members holding any of the given permissions through a template or a custom role;
  - it leaves out suspended members, removed members and members of another organization;
  - `tests/Arch/LayeringTest.php` still passes (the package is called only from `App\Support\Access` and Actions).

## 3. Course rules and Actions

- [x] 3.1 Add `App\Domain\Courses\PrerequisiteGraph` and the course exceptions of design decision 7.
  Verify with `tests/Unit/Domain/Courses/PrerequisiteGraphTest.php`:
  - a direct self-reference, a two-course loop and a loop through three courses are each found;
  - a diamond (two paths to the same course, no loop) is accepted;
  - removing a link that closed a loop is accepted.
- [x] 3.2 Add `CourseData`, `SyncCourseTags`, `CreateCourse` and `UpdateCourse` (design decisions 2 to 7), with the audit `changes()` helper of design decision 12.
  Verify with `tests/Feature/Courses/CreateCourseActionTest.php` and `UpdateCourseActionTest.php`:
  - scenarios "Course created", "Duplicate code", "Same code in another organization", "Outcomes saved in order", "Outcome reworded", "New and existing tags", "Prerequisite added", "Circular prerequisites", "Course of another organization" and "Learner as instructor";
  - an owner who is not an active member with the needed permission is refused;
  - the limits of 30 outcomes, 10 tags and 20 prerequisites are enforced;
  - one `course.created` entry, and one `course.updated` entry matching scenario "Course edited": level before and after, instructor added by name, description as "changed" without its text;
  - a save that changes nothing records no entry, and a failure inside the transaction leaves no row and no entry.
- [x] 3.3 Add `DeleteCourse` with `CourseInUse`.
  Verify with `tests/Feature/Courses/DeleteCourseActionTest.php`:
  - scenarios "Draft deleted", "Course used as a prerequisite" and "Course in a program" (the last once group 6 exists: write it now with rows inserted through the program factory);
  - one `course.deleted` entry, and none when the deletion is refused (scenario "Refused deletion").
- [x] 3.4 Add `CreateCourseCategory`, `RenameCourseCategory` and `DeleteCourseCategory`.
  Verify with `tests/Feature/Courses/CourseCategoryActionsTest.php`:
  - scenarios "Category deleted" and "Duplicate category name";
  - the same name is accepted in two organizations;
  - one entry per create, rename and delete (scenario "Category deleted" of the audit-log delta);
  - `herd php artisan test tests/Arch/AuditTest.php` passes without a new exception.

## 4. Course authorization and routes

- [x] 4.1 Add `CoursePolicy` with the abilities of design decision 9.
  Verify with `tests/Feature/Courses/CoursePolicyTest.php`, one case per row of the design table and per template that differs:
  - a teacher views every course, creates, updates one they own or instruct, and is refused on a colleague's;
  - an instructor who is not the owner cannot assign instructors or delete;
  - only "manage courses" assigns the owner and manages categories;
  - an assessor views and can do nothing else; a learner can do nothing;
  - a former member who still owns a course is refused everything.
- [x] 4.2 Add the course form request, `CourseController`, `CourseCategoryController`, the page data classes of design decision 11 and the course and category routes of design decision 10. Add `course` and `category` to `routeParameterFixtures()` and a course and a category to each side of `twoOrganizations()`.
  Verify with `tests/Feature/Courses/CourseHttpTest.php` and `CourseCategoryHttpTest.php`:
  - each page returns its component and the exact set of prop keys;
  - scenarios "Missing title or code", "Unknown language", "Teacher sees a colleague's draft", "My courses", "Learner refused", "Teacher names another owner", "Manager creates for a teacher", "Assessor cannot create", "Instructor edits details", "Teacher edits a colleague's course", "Instructor changes the instructors", "Owner hands the course over", "Teacher cannot manage categories" and "Owner leaves the organization";
  - search by title and by code, the category filter and pagination;
  - a refused deletion redirects back with the message;
  - the form options hold only this organization's members, courses, categories and tags (scenario "Another organization's tags");
  - `herd php artisan test --group=isolation` passes, including scenarios "Another organization's course" and "Outsider cannot discover a draft".

## 5. Course pages

- [x] 5.1 Add the `courses` feature folder and the pages `courses/index`, `courses/create`, `courses/show`, `courses/edit` and `courses/categories` (design decision 13), the "Learning" sidebar section with Courses, and the en and bn strings. Regenerate the Wayfinder helpers.
  Verify:
  - `npm run check`, `npm run types:check` and `npm run build` pass;
  - in the browser as a teacher: create a course with outcomes, tags, a prerequisite and an instructor; find it by code; edit it; delete it;
  - as a training manager: add, rename and delete a category, and change a course's owner;
  - a course whose owner has left shows "no current owner";
  - every form is usable by keyboard alone, outcomes can be reordered with the move buttons, and errors are announced on their fields.

## 6. Programs

- [x] 6.1 Add `App\Domain\Programs\ProgramComposition` and the program exceptions (design decision 8).
  Verify with `tests/Unit/Domain/Programs/ProgramCompositionTest.php`:
  - no course, a repeated course, a negative number of electives and more electives than the program has are each refused;
  - a program of only required courses with zero electives is accepted.
- [x] 6.2 Add `ProgramData`, `CreateProgram`, `UpdateProgram` and `DeleteProgram` with their audit helper.
  Verify with `tests/Feature/Programs/ProgramActionsTest.php`:
  - scenarios "Program created", "Duplicate code", "Same code as a course", "Program without courses", "Order kept", "Course of another organization", "Same course twice", "Electives required", "More electives than the program has" and "Program deleted";
  - an owner without "manage programs" is refused;
  - one `program.updated` entry matching scenario "Program edited"; no entry for a save that changes nothing;
  - `DeleteCourseActionTest`'s "Course in a program" case now runs against real program rows.
- [x] 6.3 Add `ProgramPolicy`, the program form request, `ProgramController`, its page data classes and the program routes. Add `program` to `routeParameterFixtures()` and a program to each side of `twoOrganizations()`. Add the list of containing programs to `CourseDetails`.
  Verify with `tests/Feature/Programs/ProgramHttpTest.php`:
  - each page returns its component and the exact set of prop keys;
  - scenarios "Teacher views but cannot change" and "Learner refused"; an assessor views and cannot change;
  - the course page lists the programs that contain the course;
  - `herd php artisan test --group=isolation` passes, including scenario "Another organization's program".
- [x] 6.4 Add the `programs` feature folder and the pages `programs/index`, `programs/create`, `programs/show` and `programs/edit`, Programs in the sidebar's "Learning" section, and the en and bn strings.
  Verify:
  - `npm run check`, `npm run types:check` and `npm run build` pass;
  - in the browser as a training manager: create a program of three courses, mark one elective, reorder them, set one elective to complete, save, and see the same on the program page; delete the program and see its courses remain;
  - as a teacher: the program opens and shows no edit or delete control.

## 7. Demo data and documentation

- [x] 7.1 Extend `DemoUserSeeder` with the demo categories, courses and program of design decision 15.
  Verify:
  - `herd php artisan test tests/Feature/Demo` passes, with a new case for the seeded curriculum;
  - running the seeder twice leaves one copy of each record.
- [x] 7.2 Add a "Curriculum" section to `docs/architecture.md`: the tables, how people are referenced and checked, the record rules of `CoursePolicy`, the prerequisite graph, and what sub-tasks 2.2 and 2.4 are expected to add. Add the new pages to the layout note in `docs/frontend-conventions.md` if any uses a non-default layout.
  Verify that every class and table the section names exists (`grep` each name).

## 8. Integration checks

- [x] 8.1 Run the checks for everything this change touched: `herd php artisan test tests/Feature/Courses tests/Feature/Programs tests/Unit/Domain/Courses tests/Unit/Domain/Programs tests/Feature/Access tests/Feature/Audit tests/Feature/Demo tests/Arch`, `herd php artisan test --group=isolation`, Pint and Larastan on the changed PHP files, `npm run check`, `npm run types:check` and `npm run build`. All pass.
- [x] 8.2 Run `openspec validate programs-and-courses --strict` and confirm every scenario in the three spec deltas is named by a task above.

## Workflow follow-up

- If `accounts-and-authentication` merges first, apply the joins of design decision 14 on this branch before merging. If this change merges first, that change applies them.
- Archive the change and sync its specs after it is merged.

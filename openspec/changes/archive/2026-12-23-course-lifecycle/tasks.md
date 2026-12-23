# Tasks

## 1. Rules

- [x] 1.1 Add the five `CourseStatus` cases with labels in both language files, the `CourseMove` enum, and `App\Domain\Courses\CourseLifecycle` with `CourseMoveNotAllowed` and `CourseNotEditable` (design decision 5).
  Verify with `tests/Unit/Domain/Courses/CourseLifecycleTest.php`:
  - every status with every move, with and without an open review and a version, gives the status in `specs/course-lifecycle/spec.md` or `CourseMoveNotAllowed`;
  - "open for editing" is true only for draft, published and suspended without an open review;
  - "can be deleted" is true only for a never-published draft or archived course without an open review;
  - a retired course allows no move.
- [x] 1.2 Add `App\Domain\Courses\PublicationRules`, `PublicationFacts`, `PublicationReport`, `CourseNotReady` and `NothingToPublish`, with the report's messages in both language files (design decision 6).
  Verify with `tests/Unit/Domain/Courses/PublicationRulesTest.php`:
  - one test per blocker in "Publication checks", each naming the module or lesson;
  - a ready snapshot gives no blocker;
  - a placeholder activity and an accessibility problem give warnings and no blocker.

## 2. Storage

- [x] 2.1 Add the migration for the new `courses` columns and the tables `course_versions`, `course_version_modules`, `course_version_lessons`, `course_version_images` and `course_events`; the models; the `Immutable` trait on the four version models and on the history rows (design decisions 1, 2 and 4). The version models have no factories: tests make versions through `CourseVersions::write()`, the only writer.
  Verify:
  - `herd php artisan migrate`, `migrate:rollback --step=1` and `migrate` run clean on `dev_lms`;
  - `herd php artisan test tests/Feature/Tenancy/SchemaIsolationTest.php` passes;
  - tests find the database refusing a second version with the same number, a version lesson whose module is in another version, and a version pointing at a course of another organization;
  - a test finds each version model throwing on update and on delete, and an architecture test finds no code under `app/` that updates or deletes them.
- [x] 2.2 Add `Permission::PublishCourses` with its group, label, holders and flags, and update the access tests that list the catalogue (design decision 8).
  Verify:
  - `herd php artisan test tests/Unit/Access tests/Feature/Access` passes;
  - a test finds the owner, administrator and training manager templates holding it and the teacher template not;
  - `herd php artisan lms:sync-permissions` on `dev_lms` gives it to the demo organizations.

## 3. Snapshot and versions

- [x] 3.1 Add `App\Support\Courses\CourseSnapshot` (the array and its hash) and `CourseVersions::write()`, and make `LessonImages` treat a file that a version uses as in use (design decisions 3 and 9).
  Verify with `tests/Feature/CourseLifecycle/CourseVersionsTest.php`:
  - scenarios "Copy of the outline", "Same lesson in two versions" and "New lesson";
  - the hash is the same for the same content with body keys in another order, and after a title is changed and changed back;
  - scenario "Image removed from the working copy", ending with `lms:files:prune` keeping the file, and the scenario "Still used by a version" of lesson-content;
  - `LessonImageStatus` gives `ready` for an image that only a version uses, to a person who may view the course.

## 4. Lifecycle Actions

- [x] 4.1 Add the nine `AuditAction` cases with labels and the `CourseEvent` recording helper; add `SubmitCourseForReview`, `WithdrawCourseReview` and `ReturnCourseFromReview`; add `App\Support\Courses\PublicationCheck` (design decisions 4, 5 and 6).
  Verify with `tests/Feature/CourseLifecycle/ReviewActionsTest.php`:
  - every scenario of "Submitting for review", "Withdrawing a review" and "Sending a course back";
  - a course that is not ready is refused with `CourseNotReady` carrying the report, and nothing changes;
  - each move writes one `course_events` row and one audit entry with the status before and after and the note; a refused move writes neither;
  - `herd php artisan test tests/Arch/AuditTest.php` passes without a new exception.
- [x] 4.2 Add `PublishCourse`.
  Verify with `tests/Feature/CourseLifecycle/PublishCourseActionTest.php`:
  - every scenario of "Publishing" and of "A version is made at each publication";
  - scenarios "Lesson edited after publication" and "Lesson deleted after publication";
  - the audit entry matches scenario "Published" of audit-log;
  - a forced failure while the version is written leaves no version, no event and the status unchanged.
- [x] 4.3 Add `SuspendCourse`, `ResumeCourse`, `ArchiveCourse`, `RestoreCourse` and `RetireCourse`.
  Verify with `tests/Feature/CourseLifecycle/StatusActionsTest.php`:
  - every scenario of "Suspending and resuming", "Archiving and restoring" and "Retiring";
  - a missing reason is refused for suspend and retire;
  - one event and one audit entry per move, matching scenario "Suspended" of audit-log.
- [x] 4.4 Refuse changes to a course that is not open for editing in `OutlineRecords::lockCourse()` and `UpdateCourse`, and narrow `DeleteCourse` (design decision 7).
  Verify:
  - a test sends every course, module, lesson and reorder Action a course that is in review, archived and retired, and each throws `CourseNotEditable` with nothing changed;
  - scenario "Published" of "Open for editing";
  - both new scenarios of "Deleting courses", and a never-published archived course is deleted;
  - `tests/Feature/Courses` and `tests/Feature/CourseOutline` pass.

## 5. HTTP

- [x] 5.1 Add `author`, `publish` and `viewHistory` to `CoursePolicy` and make `update` depend on the status; add the lifecycle controller, requests and routes; add status, `can`, `moves`, versions, history and the optional publication report to the course page props, and the status filter to the list (design decisions 7 and 10). Regenerate the Wayfinder helpers.
  Verify with `tests/Feature/CourseLifecycle/LifecycleHttpTest.php`:
  - scenarios "Teacher cannot publish" and "Training manager publishes";
  - an assessor and a learner are refused on every lifecycle route;
  - a refused publication redirects back with the report's blockers; a missing note or reason is a field error;
  - scenarios "Owner reads the history" and "Viewer without edit rights";
  - both new scenarios of "Viewing courses" and the new scenario of "Editing courses";
  - image upload and the draft check are refused for a course in review.
- [x] 5.2 Add the version page and the version lesson page.
  Verify with `tests/Feature/CourseLifecycle/VersionPagesHttpTest.php`:
  - scenarios "Old version opened" and "Learner refused";
  - a version lesson of another version or another course is answered 404;
  - the page props hold a cleaned body and the image states, and no numeric ids.
- [x] 5.3 Add the new routes, tables and route parameters to the isolation fixtures.
  Verify `herd php artisan test --group=isolation` passes, with every new route in the sweep and scenario "Another organization" of course-versions covered.

## 6. Frontend

- [x] 6.1 Add `features/course-lifecycle`: the status badge, the lifecycle card with its move dialogs, the publish and submit dialogs with the report, the versions list and the history list; show them on the course page, and the status column and filter on the course list. Add the strings to both language files.
  Verify:
  - `npm run types:check` and `npm run check` pass;
  - in the browser, as a teacher: submit a ready course with a note, see it locked, withdraw; as a training manager: send it back with a note, then publish it and see version 1 and the history;
  - the publish dialog lists the blockers of a course that is not ready and offers no publish button;
  - every dialog returns focus to the button that opened it, and each move is announced by a toast.
- [x] 6.2 Add the version pages.
  Verify in the browser that version 1 still shows a lesson as it was after the lesson is edited and after it is deleted, with its image, and that the course page says "unpublished changes".

## 7. Demo data, documentation and final checks

- [x] 7.1 Publish two demo courses in the seeder and give their text and reading lessons bodies (design decision 11).
  Verify `tests/Feature/Demo/DemoUserSeederTest.php` passes, with two published courses at version 1, one draft, and a second seeding adding no version.
- [x] 7.2 Describe the lifecycle and versions in `docs/architecture.md` (statuses and moves, the snapshot, why a version is separate rows, where "not open for editing" is enforced, how a later sub-task adds a publication rule) and the permission sync in `README.md`.
  Verify each file names the classes and paths as they exist in the code.
- [x] 7.3 Run the final checks.
  Verify:
  - `herd php vendor/bin/pint --dirty --test` and Larastan on `app database routes` pass;
  - `herd php artisan test tests/Unit tests/Feature/CourseLifecycle tests/Feature/Courses tests/Feature/CourseOutline tests/Feature/LessonContent tests/Feature/Programs tests/Feature/Files tests/Feature/Access tests/Feature/Audit tests/Feature/Demo tests/Feature/Tenancy tests/Arch` passes;
  - `npm run check`, `npm run types:check` and `npm run build` pass;
  - `lang/en.json` and `lang/bn.json` have the same keys;
  - `openspec validate course-lifecycle --strict` passes;
  - throwaway accounts and test courses made for the browser checks are removed from `dev_lms` and `herd php artisan lms:audit:verify` reports the histories intact.

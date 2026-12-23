# Tasks

## 1. Edit conflicts on the server

- [x] 1.1 Add the migration for `lock_version` on `courses`, `course_modules` and `lessons`; `App\Domain\Editing\EditConflict`; `App\Support\Editing\EditLock`; the counter in `CourseData`, `LessonData` and `UpdateModule`; the check and the bump in `UpdateCourse`, `UpdateModule` and `UpdateLesson` (design decisions 1 and 2).
  Verify with `tests/Feature/Editing/EditConflictActionsTest.php`:
  - every scenario of "A change counter on editable records" and the three "two people" scenarios of "A save based on an out-of-date copy is refused", for a course, a module and a lesson;
  - a refused save changes nothing and records no audit entry;
  - both scenarios of "Conflicts never weaken other checks": a course in review is refused as not editable, whatever counter is sent;
  - a save without a counter (`null`) from code is accepted, so the seeder still works;
  - `herd php artisan migrate`, `migrate:rollback --step=1` and `migrate` run clean on `dev_lms`.
- [x] 1.2 Require the counter in the three form requests, turn `EditConflict` into a field error on `lock_version`, and add `lockVersion` and `lastChange` to the course, module and lesson props (design decisions 4 and 10).
  Verify with `tests/Feature/Editing/EditConflictHttpTest.php`:
  - scenario "Counter left out" for the three forms;
  - a stale save redirects back with an error on `lock_version`, and the refreshed props hold the new counter and when it changed;
  - scenario "Changed again": saving over with the counter from the first refusal is refused after a third save;
  - scenario "Save over": the same request with the latest counter is accepted;
  - an assessor is refused with 403 whatever counter is sent;
  - `tests/Feature/Courses`, `tests/Feature/CourseOutline`, `tests/Feature/LessonContent` and `tests/Feature/CourseLifecycle` pass with the counter sent by their form helpers.

## 2. Revisions

- [x] 2.1 Add the migration for `lesson_revisions` and `lesson_revision_images` with the backfill, the models, and `App\Support\Courses\LessonRevisions`; write a revision from `CreateLesson` and `UpdateLesson`; keep the 50 newest (design decisions 3 and 6).
  Verify with `tests/Feature/LessonRevisions/RevisionsTest.php`:
  - every scenario of "A revision is kept at every change", "What a revision holds" and "At most 50 revisions";
  - a lesson's counter always equals its newest revision number;
  - reordering a lesson keeps no revision;
  - the migration's backfill gives an existing lesson revision 1 with no author and its image links (scenario "Older lesson");
  - `herd php artisan test tests/Feature/Tenancy/SchemaIsolationTest.php` passes, and the database refuses a revision of a lesson of another organization.
- [x] 2.2 Make `LessonImages` treat a file that a kept revision uses as in use, and delete revisions with their lesson (design decision 9).
  Verify:
  - both scenarios of "Images of a revision are kept" up to the restore, and scenario "Still used by a revision" of lesson-content, with `lms:files:prune` keeping the file;
  - pruning the oldest revision frees an image only it used;
  - scenario "Lesson deleted", and the same for a deleted module and a deleted never-published course;
  - `tests/Feature/LessonContent` and `tests/Feature/CourseLifecycle` pass, with the lesson-content test for a removed image updated to the new rule.
- [x] 2.3 Move the lesson save into `App\Support\Courses\LessonSaves`, add `RestoreLessonRevision` and `RevisionIsCurrent`, and let a lesson use the images of its own revisions (design decision 7).
  Verify with `tests/Feature/LessonRevisions/RestoreRevisionTest.php`:
  - every scenario of "Restoring a revision";
  - the restored lesson shows the image of scenario "Image removed, then the revision restored";
  - restoring with an out-of-date counter is refused as an edit conflict;
  - the audit entry is `lesson.updated` with `restored_from` in its metadata;
  - `herd php artisan test tests/Arch` passes without a new exception.

## 3. Detail changes in the course history

- [x] 3.1 Add `changed` to `course_events` and `CourseEventType`; write a `details_changed` row from `UpdateCourse`; show it in `CourseLifecycleData` with translated labels, and use it for the course's `lastChange` (design decision 8).
  Verify:
  - both new scenarios of "Publication history";
  - the row holds keys and no values;
  - the existing lifecycle tests pass, with `changed` added to the history rows they compare;
  - every key has a label in `lang/en.json` and `lang/bn.json`.

## 4. Revision pages over HTTP

- [x] 4.1 Add the revision page and the restore route, with `revisions` on the lesson page for people who write the course (design decision 10). Regenerate the Wayfinder helpers.
  Verify with `tests/Feature/LessonRevisions/RevisionHttpTest.php`:
  - both scenarios of "Reading revisions";
  - a revision of another lesson is answered 404, and a learner is refused;
  - restore is refused for an assessor, for a course in review, and for the current revision;
  - the revision page's body is cleaned and comes with its image states.
- [x] 4.2 Add the new route parameter, tables and routes to the isolation fixtures.
  Verify `herd php artisan test --group=isolation` passes, with scenario "Another organization" of lesson-revisions covered.

## 5. Frontend

- [x] 5.1 Add `useLoadedVersion` and `components/form/edit-conflict-notice.tsx`, and use them in the course form, the module dialog and the lesson form (design decision 5). Add the strings to both language files.
  Verify:
  - `npm run types:check` and `npm run check` pass;
  - in the browser, with two sessions on one lesson: the second save is refused, the text typed is still in the editor, the notice names the colleague and has focus;
  - a plain "Save" after the notice is refused again; "Save mine over it" saves; "Load the latest" shows the colleague's text;
  - the same for a module rename and for the course details.
- [x] 5.2 Add the revisions card to the lesson page, the read-only revision page with "Restore this revision", and the detail-change rows in the course history.
  Verify in the browser:
  - a teacher sees the revisions of a lesson, opens an earlier one, restores it and sees a new revision marked as restored;
  - after a save over a colleague's change, the colleague's text is in the revision before;
  - an assessor sees no revisions;
  - a change of a course's owner shows in the course history with what changed.

## 6. Documentation and final checks

- [x] 6.1 Describe edit conflicts and revisions in `docs/architecture.md` (the counter, where it is checked, how another record adopts it, revisions and what they keep) and the conflict notice in `docs/frontend-conventions.md`.
  Verify each file names the classes and paths as they exist in the code.
- [x] 6.2 Run the final checks.
  Verify:
  - `herd php vendor/bin/pint --dirty --test` and Larastan on `app database routes` pass;
  - `herd php artisan test tests/Unit tests/Feature/Editing tests/Feature/LessonRevisions tests/Feature/CourseLifecycle tests/Feature/Courses tests/Feature/CourseOutline tests/Feature/LessonContent tests/Feature/Demo tests/Feature/Tenancy tests/Arch` passes;
  - `npm run check`, `npm run types:check` and `npm run build` pass;
  - `lang/en.json` and `lang/bn.json` have the same keys;
  - `openspec validate revisions-and-edit-conflicts --strict` passes;
  - throwaway accounts and test courses made for the browser checks are removed from `dev_lms` and `herd php artisan lms:audit:verify` reports the histories intact.

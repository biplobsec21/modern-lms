# Design

## Context

See `proposal.md` for the motivation. What the approach has to fit:

- **Courses today.** `courses.status` exists with one value, `draft`. `CoursePolicy::update` decides who edits a course (manage, or author who owns or instructs); `delete` is owner-or-manage. `UpdateCourse` writes the details; every outline and lesson Action starts with `OutlineRecords::lockCourse()`, which locks the course row for the transaction.
- **Content.** A course has outcomes, a category, tags, prerequisites and instructors; modules and lessons; a lesson has a rich-text body cleaned by `RichText::clean()` and images linked through `lesson_images`, whose `attached_at` decides what the file cleanup keeps.
- **Permissions** are a code-defined enum whose methods are matches without a default arm; `lms:sync-permissions` gives a new permission to existing organizations. Some access tests list the catalogue.
- **Audit** entries are tamper-evident and pruned after a retention period, so they are the system of record for "who did what" but not a place to read product history from for ever.
- **Rules in force.** Business rules in Actions and Domain classes; organization-owned tables with composite foreign keys; `public_id` in URLs and props; no raw `DB::table()` on tenant tables in app code.
- **Nothing reads courses for learners yet.** Enrollment is Phase 3 and the player is 2.8.
- **Other work in flight.** `accounts-and-authentication` (3 of 38 tasks) adds permissions and audit actions of its own. It does not touch courses.

## Goals / Non-Goals

**Goals:**

- A version that later phases can point at with a foreign key: enrollments at a version, progress at a lesson of a version.
- One place that knows the legal moves, with no way around it.
- Publishing a course twice at the same moment yields one version.

**Non-Goals:**

- Versioning the working copy itself (branches, drafts per version). The working copy is one set of rows, as today.
- Comparing two versions side by side.
- Edit-conflict detection and lesson revisions. They are the next change.
- A lifecycle for programs, categories or tags.

## Decisions

### 1. The course is the working copy; a version is a separate, relational copy

Publishing copies the course into its own tables:

| Table | Holds |
| --- | --- |
| `course_versions` | `course_id`, `number`, `published_by`, `published_at`, `note`, the details as they were (`title`, `code`, `description`, `level`, `language`, `duration_minutes`, `category_name`, `outcomes` JSON), `content_hash` |
| `course_version_modules` | `course_version_id`, `module_key`, `position`, `title`, `summary` |
| `course_version_lessons` | `course_version_id`, `course_version_module_id`, `lesson_key`, `position`, `title`, `type`, `estimated_minutes`, `objectives`, `body`, `instructor_guidance`, `url` |
| `course_version_images` | `course_version_id`, `media_file_id` |

All four are organization-owned with `foreignForOrganization` keys and a unique `(organization_id, id)`. `course_versions` is unique on `(course_id, number)`; modules and lessons are unique on `(course_version_id, module_key)` and `(course_version_id, lesson_key)`. As in `lessons`, a second composite key ties a version lesson's module to the same version. `course_versions` and `course_version_lessons` have a `public_id` for URLs.

`module_key` and `lesson_key` are the `public_id` of the working-copy row the copy was made from. The same lesson has the same key in every version, which is what a later "move learners to the new version" needs (CRS-09). It is a plain value, not a foreign key, because the working-copy row may be deleted afterwards.

Tags, prerequisites and instructors are not copied: they are how the organization files and staffs the course, not what a learner is taught.

*Alternatives:* (a) one JSON document per version. Simpler to write, but progress and completion would then point at a lesson by a string inside JSON, with no foreign key, in a codebase that ties everything by composite key. (b) Making modules and lessons themselves versioned rows, with the working copy as "the draft version". Cleanest in theory, but it rewrites every table and Action of 2.1 to 2.3 and makes every later feature choose a version for every write.

### 2. A version cannot be changed

`CourseVersion`, `CourseVersionModule`, `CourseVersionLesson` and `CourseVersionImage` use a small `App\Concerns\Immutable` trait that throws on update and delete. An architecture test asserts the four models use it, and that no class under `app/` calls `update`, `delete` or `forceFill` on them. The only writer is `App\Support\Courses\CourseVersions::write()`.

Composite foreign keys restrict on delete, so the database also refuses to delete a course that has versions.

The version models have no factories, so a test cannot build a version except through the writer. `CourseEvent` uses the same trait. When a never-published course is deleted, its history rows go with it through one query in `DeleteCourse`; that is the only deletion of history.

### 3. One snapshot, used for the copy and for the comparison

`App\Support\Courses\CourseSnapshot::of(Course $course): array` reads the working copy into a plain array: the details, the outcomes in order, and each module with its lessons, lesson bodies passed through `RichText::clean()`. `CourseSnapshot::hash()` is the SHA-256 of that array as canonical JSON (keys sorted at every level).

- `CourseVersions::write()` writes rows from the snapshot and stores the hash.
- "Unpublished changes" is `hash(working copy) !== latest version's content_hash`. A change that is undone gives the same hash again, as the spec asks.
- `PublicationRules` reads the same array, so what is checked is what is copied.

The hash is computed when the course page is opened and when a course is submitted or published, never on the course list.

### 4. Status on the course, review as three columns, history as rows

`courses` gains:

- `latest_version_id`, nullable, a composite key to `course_versions`. "Has versions" is this being set.
- `review_requested_by`, `review_requested_at`, `review_note`. A review is open while `review_requested_at` is set.

`CourseStatus` gains `Review`, `Published`, `Suspended`, `Archived`, `Retired`. "In review" as a status belongs to a course that was never published; a published or suspended course with an open review keeps its status, because learners still have its current version. The list filter "in review" therefore reads the review columns, not the status.

No column remembers the status before archiving: restoring gives a draft when there is no version and suspended when there is one.

`course_events` (organization-owned) holds one row per lifecycle step: `course_id`, `type`, `actor_id`, `note`, `from_status`, `to_status`, `course_version_id`, `created_at`. The course page's history reads it. It is not the audit log: audit entries are pruned on a schedule, and a course's publication history has to last as long as the course (CRS-15). Each step still records its audit entry.

*Alternative:* a `course_reviews` table with one row per request. It would hold the same facts as two `course_events` rows, and nothing needs to query reviews on their own.

### 5. `CourseLifecycle` decides every move

`App\Domain\Courses\CourseLifecycle` is a pure class: given the status, whether a review is open and whether a version exists, `next(CourseMove $move): CourseStatus` returns the status after the move or throws `CourseMoveNotAllowed`. `CourseMove` is an enum: submit, withdraw, send back, publish, suspend, resume, archive, restore, retire. `isOpenForEditing()` and `canBeDeleted()` live there too. The table of moves is the one in `specs/course-lifecycle/spec.md`; a unit test walks every status with every move.

A move that needs a note or reason (send back, suspend, retire) is refused with `CourseNoteMissing` when none is given, in the Action as well as in the request.

One Action per move in `app/Actions/CourseLifecycle/`. Each one locks the course row, asks `CourseLifecycle`, runs the checks its move needs, writes the status and the review columns, adds the `course_events` row and the audit entry, all in one transaction. `PublishCourse` also calls `CourseVersions::write()`.

The row lock plus the unique `(course_id, number)` make two simultaneous publications produce one version: the second waits, then finds nothing to publish.

### 6. Publication checks are a pure report

`App\Domain\Courses\PublicationRules::report(array $snapshot, PublicationFacts $facts): PublicationReport`, with blockers and warnings as lists of a code and the name of what it concerns. `PublicationFacts` carries what the snapshot cannot know: whether the owner is an active member, which image files are not clean, how many lessons have accessibility problems. `App\Support\Courses\PublicationCheck::for(Course)` gathers the facts and calls it.

`SubmitCourseForReview` and `PublishCourse` throw `CourseNotReady` with the report when there is a blocker, and `NothingToPublish` when the hash equals the latest version's.

The course page gets the report as an optional Inertia prop, loaded when the publish or submit dialog opens, so opening a course page does not check every lesson.

Later sub-tasks add rules here: a video without captions (VID-09), a quiz without questions, a release rule that can never be met.

### 7. Not open for editing is enforced where the row is locked

- `OutlineRecords::lockCourse()` throws `CourseNotEditable` when the locked course is not open for editing. Every module, lesson and reorder Action already calls it first.
- `UpdateCourse` and `DeleteCourse` make the same check after their own lock (`DeleteCourse` asks `canBeDeleted()`).
- `CoursePolicy::update` becomes "the person may author this course, and it is open for editing". The person rule moves to a new `CoursePolicy::author`, which review submission and withdrawal use. Because image upload and the draft check already ask `update`, they are refused too without a change.
- New abilities: `publish` (holds `course:publish`; used by every move except submit and withdraw), `withdrawReview` (`author`, or the person who asked for the review) and `viewHistory` (`author` or `publish`).
- `delete` also asks `canBeDeleted()`, so the page offers no delete button for a course that has a version.

### 8. The new permission

`Permission::PublishCourses = 'course:publish'`, group Curriculum, label "Publish courses", held by owner, administrator and training manager, not marked separate, and not usable under a support grant, like the other curriculum permissions. It does not imply editing: an administrator who is neither owner nor instructor publishes without being able to change the content, unless they also hold "manage courses", which the templates give them.

The access tests that list the catalogue and what each template holds are updated. The in-flight accounts change adds permissions too; whichever merges second keeps both sets.

### 9. Images of versions

`CourseVersions::write()` fills `course_version_images` from the files that the version's lesson bodies name. `LessonImages` then treats a file as in use while either link table names it:

- `markUnused()` leaves `attached_at` alone when a version uses the file.
- `visible()` also counts the course of a version that uses it, so the download rule and `LessonImageStatus` work unchanged for version pages.

A published course is never deleted and a version is never deleted, so these links only ever grow. That is the intended cost of "a version never changes".

### 10. Routes and pages

Under `/{organization}/courses/{course}/`:

| Route | Ability | Action |
| --- | --- | --- |
| `POST review` | `author` | `SubmitCourseForReview` |
| `DELETE review` | `author` | `WithdrawCourseReview` |
| `POST review/return` | `publish` | `ReturnCourseFromReview` |
| `POST versions` | `publish` | `PublishCourse` |
| `POST suspend`, `resume`, `archive`, `restore`, `retire` | `publish` | one Action each |
| `GET versions/{version}` | `view` | version page |
| `GET versions/{version}/lessons/{versionLesson}` | `view` | version lesson page |

`{version}` and `{versionLesson}` bind by `public_id` within the organization and must belong to `{course}` and `{version}`; both are added to the isolation fixtures.

Frontend in `resources/js/features/course-lifecycle/`: a status badge, the lifecycle card with the moves the server says are available (`can` and `moves` props, never worked out in the browser), one dialog per move that takes a note or reason, the publish and submit dialogs with the report, the versions list and the history list. Pages `courses/versions/show.tsx` and `courses/versions/lessons/show.tsx` reuse the outline card and the lesson cards with the rich-text viewer. The course list gets a status column and filter.

### 11. Demo data

The demo seeder publishes "Site Safety" and "Welding Basics" as version 1 through `PublishCourse`, as the demo training manager, and leaves "Advanced Welding" a draft. Their text and reading lessons get short bodies so they pass the checks. Seeding again publishes nothing when nothing changed.

## Risks / Trade-offs

- [A version copies every lesson body, so a large course published often uses space] → Bodies are capped at 100,000 characters and a course at 5,000 lessons; publication is refused when nothing changed. Sharing unchanged lesson rows between versions is possible later without changing what a version is.
- [The hash says "changed" for something invisible, such as key order in a body] → Bodies go through `RichText::clean()` and the JSON is canonical on both sides; a test saves the same content in a different key order and expects "up to date".
- [`courses.latest_version_id` and `course_versions.course_id` point at each other] → The column is nullable and set after the version exists, in the same transaction. A never-published course is deleted without touching versions.
- [Existing organizations do not hold the new permission until the sync runs] → Documented in the README with the other permissions; until then nobody can publish, which fails safe.
- [Locking editing during review surprises an author who wants to fix a typo] → Withdrawing is one click and is offered where the lock is explained.
- [An archived course with a version can only come back as suspended] → Deliberate, and stated on the restore dialog.
- [`course_events` could drift from the audit log] → Both are written in the same transaction by the same Action; a test per move asserts one of each.

## Migration Plan

1. Deploy, migrate, run `lms:sync-permissions`.
2. Existing courses are drafts with no version; nothing else changes for them.
3. Rollback drops the five new tables and the new columns. Courses that were published become drafts again and their versions are lost, so rollback is for a failed deployment, not for later.

## Open Questions

- Whether teachers should hold "publish courses" by default in small organizations. It is one line in the role templates and can change without touching anything else.
- Whether a retired course should free its code for reuse. For now it keeps it.

# Proposal

## Why

Every course is a draft today, and there is no way to say "this is what learners get". Phase 2 sub-task 2.4 gives a course a life (draft, review, published, suspended, archived, retired) and makes each publication a numbered version that never changes afterwards (CRS-01, CRS-08, CRS-09, CRS-15). Enrollment, the learner player, progress and credentials all need a fixed version to point at (ENR-08, CRD-10), so this has to exist before they are built.

## What Changes

- **Six statuses.** Draft, in review, published, suspended, archived and retired, with a fixed set of moves between them. "Unpublish" in CRS-01 is the move to suspended.
- **Review.** Someone who may edit a course submits it for review with an optional note. A holder of the new permission approves and publishes, or sends it back with a note. The requester can withdraw. While a review is open the course cannot be edited.
- **Publication checks.** Publishing and submitting are refused while a course is not ready: no description, no outcome, no owner who is an active member, no module, an empty module, a text or reading lesson without a body, or an image that has not passed its check. Activities that are not set up yet and open accessibility problems are shown as warnings and do not block.
- **Versions.** Publishing writes version 1, 2, 3… as a copy of the course's details, modules, lessons and lesson content. A version never changes. The course itself stays the working copy: editing a published course changes nothing learners will see until the next version is published.
- **Viewing versions.** The course page lists its versions with who published each, when, and the note. Staff can open any version and read its lessons as they were.
- **Unpublished changes.** The course page says when the working copy differs from the latest version.
- **Publication history.** The course page lists every lifecycle step with who and when (CRS-15).
- **New permission** "Publish courses" (`course:publish`), held by owners, administrators and training managers. It covers publishing, sending back, suspending, resuming, archiving, restoring and retiring.
- **Deleting is narrowed.** Only a course that was never published can be deleted. A published course is archived or retired instead, and its versions are kept (IMP-07).
- **Images are kept for versions.** An image used by any version stays, even after it is taken out of the working copy.

Second half of 2.4, as the next change: lesson revision history and edit-conflict detection (the `version` column for optimistic locking). They touch the save path of every lesson and module and are independent of statuses and versions, so they are easier to review on their own.

Not in this change:

- Anything a learner sees. Enrollment (Phase 3) and the player (2.8) will read versions; nothing reads them for learners yet.
- Moving learners from one version to another (the "migration policy" of CRS-09). It needs enrollments. This change makes it possible by giving every lesson a key that stays the same across versions.
- Recertification on a new version (RCT-05), notifications to reviewers (Phase 6), and a lifecycle for programs.

## Capabilities

### New Capabilities

- `course-lifecycle`: the statuses of a course and the moves between them, review, the checks before publication, who may make each move, what each status allows, and the publication history (CRS-01, CRS-08, CRS-15).
- `course-versions`: the numbered, unchangeable copies made at publication: what a version holds, how it is viewed, how the working copy is compared with it, and what is kept for it (CRS-09).

### Modified Capabilities

- `courses`: "Course record" no longer says draft is the only status; "Viewing courses" gains a status filter and hides archived and retired courses by default; "Editing courses" applies only while a course is open for editing; "Deleting courses" applies only to a course that was never published.
- `course-outline`: "Editing the outline" applies only while the course is open for editing.
- `lesson-content`: "Images no longer used" keeps an image that a version still uses.
- `audit-log`: lifecycle steps are recorded.

## Impact

- **Database:** new columns on `courses` (the latest version and the open review: who asked, when and the note); new organization-owned tables `course_versions`, `course_version_modules`, `course_version_lessons`, `course_version_images` and `course_events`, with composite foreign keys.
- **Backend:** `CourseStatus` gains five cases; a `CourseLifecycle` domain class for the moves; `PublicationRules` for the checks; Actions for each move; a snapshot writer; `CoursePolicy` gains lifecycle abilities and `update` now depends on the status; every course, outline and lesson write refuses a course that is not open for editing; `DeleteCourse` refuses a published course; `LessonImages` keeps files that versions use.
- **Permission catalogue:** one new permission. `herd php artisan lms:sync-permissions` must run after deployment, as for every new permission.
- **Frontend:** status badge and filter on the course list; a lifecycle card, a publish dialog with the checks, a versions list and a history list on the course page; two read-only pages for a version and its lessons, using the existing rich-text viewer.
- **Demo data:** two demo courses are published as version 1 and one stays a draft.
- **Shared files with the in-flight `accounts-and-authentication` change:** both add cases to `Permission` and `AuditAction`, strings to the language files and routes. All are additions; the access tests that list the permission catalogue will need both sets when the second one merges. No shared tables or specs.
- **Docs:** `docs/architecture.md` (Curriculum), `README.md` (the permission sync).

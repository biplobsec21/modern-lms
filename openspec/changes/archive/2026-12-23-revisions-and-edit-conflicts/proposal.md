# Proposal

## Why

Two teachers who edit the same lesson today overwrite each other without knowing, and once a lesson is saved its earlier text is gone. This is the second half of Phase 2 sub-task 2.4: a save that would overwrite someone else's work is caught and put to the person as a choice, and every saved state of a lesson is kept so it can be read and brought back (CRS-15). It comes now because both touch the save path of every lesson, module and course, which later sub-tasks (video, templates, the player) will build on.

## What Changes

- **Edit conflicts are caught.** Courses, modules and lessons each carry a number that goes up with every change. An edit form sends the number it loaded. If the stored number has moved on, the save is refused and nothing is overwritten.
- **A choice, not a dead end.** After a refused save the form keeps what the person typed and says that someone else changed it in the meantime, with who and when where that is known. The person chooses: load the latest and lose their own changes, or save their own over it. They can open the latest in another tab to compare first.
- **Lesson revisions.** Every save that changes a lesson keeps the lesson as it was saved: title, type, time, objectives, body, guidance and address, with who saved it and when. The lesson page lists the revisions for the people who write the course.
- **Reading and restoring.** A revision opens read-only. Restoring one saves its content as the newest revision; nothing is lost by restoring. Restoring needs the course to be open for editing.
- **Overwriting is safe for lessons.** When someone saves over a colleague's change, the colleague's text is still there as a revision.
- **Images of revisions are kept**, so a restored revision shows its pictures.
- **Changes to a course's details appear in its history.** The course page's history, which lists lifecycle steps today, also lists each change to the details with who, when and which parts changed (CRS-15: "who changed key configuration").
- **Limit.** A lesson keeps its 50 newest revisions.

Not in this change:

- Comparing two revisions side by side, and merging two people's edits of the same text automatically.
- Revisions of modules and of a course's details. Their changes are in the course history and the audit log; a module is a title and a summary.
- Locking a lesson while someone has it open. Nobody is ever blocked from starting to edit.
- Autosave and drafts of unsaved work.

## Capabilities

### New Capabilities

- `edit-conflicts`: how a save that is based on an out-of-date copy is detected and refused, what the person is told and offered, and which records it covers (course details, modules, lessons).
- `lesson-revisions`: the saved states of a lesson: when one is kept, what it holds, who may read it, restoring, how many are kept, and what is kept for them (CRS-15).

### Modified Capabilities

- `course-lifecycle`: "Publication history" also lists changes to the course's details.
- `lesson-content`: "Images no longer used" keeps an image that a revision still uses.

## Impact

- **Database:** a `lock_version` column on `courses`, `course_modules` and `lessons`; new organization-owned tables `lesson_revisions` and `lesson_revision_images`, with composite foreign keys. Existing lessons get a first revision with no author.
- **Backend:** an `EditConflict` refusal and one place that checks and bumps the number, used by `UpdateCourse`, `UpdateModule` and `UpdateLesson`; `CreateLesson` and `UpdateLesson` write revisions; a `RestoreLessonRevision` Action; `LessonImages` keeps files that revisions use; the course history gains an entry type for detail changes; `lockVersion` in the page props of the three edit forms; revision list and revision page data.
- **Frontend:** a hidden version field and a shared conflict notice on the course form, the module dialog and the lesson form; a revisions card on the lesson page; a read-only revision page with a restore button.
- **No new permission.** Reading revisions is for the people who write the course; restoring is editing.
- **In-flight work:** `accounts-and-authentication` does not touch courses, lessons or these tables. Both add language strings and routes; nothing else is shared.
- **Docs:** `docs/architecture.md` (Curriculum) and `docs/frontend-conventions.md` (the conflict notice as a shared pattern for later forms).

# Design

## Context

See `proposal.md` for the motivation. What the approach has to fit:

- **Saves today.** `UpdateCourse`, `UpdateModule` and `UpdateLesson` each lock the course row, re-read their record, apply the change, and record an audit entry only when something changed (`ListChanges::between()`). The last writer wins. The only stale-copy check is `OutlineRules::assertCompleteOrder()` for reordering.
- **Forms.** The course form and the lesson form are Inertia `<Form>`s with uncontrolled fields; the lesson body is the lazy rich-text editor writing into a hidden field. A module is renamed in a dialog inside the outline builder. A validation error redirects back: the page props are refreshed and the form keeps what was typed.
- **Lifecycle.** A course that is in review, archived or retired refuses every write where its row is locked (`OutlineRecords::lockCourse()`, `UpdateCourse`). `CoursePolicy::author` is "writes this course", `update` adds "open for editing".
- **History.** `course_events` holds lifecycle steps; `CourseEvent.type` is cast to `CourseMove`. Rows are write-once.
- **Images.** `LessonImages` keeps a file while `lesson_images` or `course_version_images` names it, and decides who may see it.
- **The spec** asks for "an integer version column for optimistic locking … surfacing a conflict to the user as a reload-or-merge prompt".
- **No JavaScript test runner.** Frontend behaviour is checked in the browser.

## Goals / Non-Goals

**Goals:**

- No silent overwrite of a course's details, a module or a lesson.
- The person who hits a conflict never loses what they typed without choosing to.
- One conflict mechanism that the next editable records (questions, rubrics, gradebook settings) can reuse.
- Every saved state of a lesson can be read and brought back.

**Non-Goals:**

- Detecting a conflict before saving (presence, "someone else is editing"). It needs a channel the project does not have yet.
- Merging text. Rich-text documents from two people cannot be merged safely without a model of intent.
- A counter on lifecycle moves or on reordering. `CourseLifecycle` and the complete-order check already refuse stale requests there.

## Decisions

### 1. The column is `lock_version`

`courses`, `course_modules` and `lessons` gain `lock_version`, an unsigned integer, default 1. The requirements call it "the change counter". It is not named `version`: a course already has versions, which are publications.

### 2. One place checks and bumps

`App\Domain\Editing\EditConflict` is the refusal. `App\Support\Editing\EditLock` has two functions, used inside the Action's transaction after the record is re-read under the course row lock:

- `assertCurrent(Model $record, ?int $loaded)`: throws `EditConflict` when `$loaded` is given and differs from the record's `lock_version`.
- `bump(Model $record)`: adds one. The Action calls it only when the save changed something, in the same `save()`.

Because every write to these three tables already takes the course row lock first, comparing a number read under that lock is enough: no second request can slip between the check and the write.

`null` skips the check. The seeder and tests that do not care pass none; the form requests require the field (`required`, integer) through the trait `App\Concerns\CarriesLockVersion`, so a browser cannot leave it out. The trait sits with the other shared request rules in `App\Concerns`, because everything under `App\Http\Requests` must be a form request.

The check comes after the lifecycle and permission checks, so it never reveals anything or lets anything through that they refuse.

*Alternative:* `UPDATE … WHERE lock_version = ?` and counting affected rows. It does not need the row lock, but the Actions change several tables per save, and they already hold the lock.

### 3. A lesson's counter is its revision number

Creating a lesson writes revision 1 and `lock_version` 1. Every save that changes it bumps the counter and writes the revision with that number. So "the lesson changed since you loaded revision 7" and "the form loaded counter 7" are the same fact, and there is one number to reason about. Modules and course details have a counter and no revisions.

### 4. The conflict reaches the page as a field error

The controllers turn `EditConflict` into a validation error on `lock_version`. Inertia redirects back, so:

- the page props now hold the latest record, with its new `lockVersion` and a `lastChange` of `{ by, at }`;
- the form is not remounted, so every field and the rich-text editor still hold what the person typed.

`lastChange.by` comes from the newest revision for a lesson and from the newest "details changed" history row for a course (decision 8). A module has only a time, `changedAt`, from `updated_at`.

### 5. The form keeps the counter it loaded

A small hook, `useLoadedVersion(record.lockVersion)`, holds the counter from the first render in state and writes it to the hidden `lock_version` field. It does not follow later props, otherwise the next ordinary "Save" after a conflict would overwrite without the person choosing to.

`components/form/edit-conflict-notice.tsx` is shown when `errors.lock_version` is set. It takes the latest `lockVersion`, `lastChange` and a link to the latest saved state, and offers:

- **Open the latest in a new tab**: the lesson page, the course page or the outline.
- **Load the latest**: a fresh visit to the same address, which remounts the form.
- **Save mine over it**: sets the hook's counter to the latest from the props and submits again. If the record changed once more, the server refuses again and the notice shows the new facts.

The notice is focused when it appears and is an `alert` for screen readers. The module dialog shows the same notice in compact form.

### 6. Revisions

`lesson_revisions` (organization-owned): `public_id`, `lesson_id`, `number`, `saved_by` (nullable), `restored_from` (nullable number), `title`, `type`, `estimated_minutes`, `objectives`, `body`, `instructor_guidance`, `url`, `created_at`. Unique `(lesson_id, number)` and `(organization_id, id)`.

`lesson_revision_images`: `lesson_revision_id`, `media_file_id`, unique together.

`App\Support\Courses\LessonRevisions`:

- `record(Lesson $lesson, ?User $by, ?int $restoredFrom = null)`: writes the revision numbered with the lesson's counter, links the images its body names, and removes revisions beyond the 50 newest.
- `forget(iterable $lessons)`: deletes the revisions of lessons that are about to be deleted.

`CreateLesson` and `UpdateLesson` call `record()` when the save changed something, in the same transaction. A revision is not write-once like a course version, because the oldest are pruned and all go with their lesson.

Moving a lesson to another place in the outline keeps no revision: a revision is the lesson's content, not its position.

The migration gives every existing lesson revision 1 with no author, and links its images, in chunks with the query builder. The backfill is a method of the migration, so a test runs the same code.

The demo seeder writes lessons directly. It records revision 1 for a lesson it creates and one more when it resets edited demo content, so demo lessons obey the same rule as every other.

### 7. Restoring is an ordinary save

`RestoreLessonRevision` builds a `LessonData` from the revision, with the counter the revision page was loaded with, and runs the same code as `UpdateLesson`, which moves to `App\Support\Courses\LessonSaves::apply()`. It is refused with `RevisionIsCurrent` when the revision is the newest or when its content equals the lesson's. The new revision records `restored_from`, and the `lesson.updated` audit entry carries `restored_from` in its metadata.

Because it is a save, it is subject to the lifecycle lock, to the edit-conflict check and to the image rules. `LessonImages::resolve()` already accepts files linked to this lesson; it now also accepts files linked to this lesson's revisions.

### 8. Detail changes in the course history

`course_events` gains a nullable JSON column `changed`. `CourseEvent.type` is cast to a new enum `CourseEventType`, which holds every `CourseMove` value plus `details_changed`. `CourseSteps::take()` writes the move's value as before.

`UpdateCourse` adds a `details_changed` row when its audit changes are not empty, with `changed` set to the keys that `ListChanges` reported (title, code, level, language, duration, category, owner, description, outcomes, tags, prerequisites, instructors) and the status unchanged. `CourseLifecycleData` turns the keys into labels. No values are stored: they are in the audit log, which has its own access rule.

Module and lesson changes are not added to the course history. Lesson content has revisions, and a row per lesson save would bury the lifecycle steps.

### 9. Images of revisions

`LessonImages` counts a file as in use while `lesson_images`, `lesson_revision_images` or `course_version_images` names it:

- `markUnused()` leaves `attached_at` alone when a kept revision uses the file;
- `visible()` also counts the course of the lesson a revision belongs to;
- `release()` calls `LessonRevisions::forget()` first, so deleting a lesson, a module or a never-published course frees the images of its revisions too.

Pruning the 51st-oldest revision removes its links and marks its files unused when nothing else names them.

### 10. Routes, permissions and props

| Route | Ability | Does |
| --- | --- | --- |
| `GET courses/{course}/lessons/{lesson}/revisions/{revision}` | `author` | the revision, read-only |
| `POST courses/{course}/lessons/{lesson}/revisions/{revision}/restore` | `update` | `RestoreLessonRevision` |

`{revision}` binds by `public_id` within the organization and must belong to `{lesson}`; it is added to the isolation fixtures.

Props: `lockVersion` and `lastChange` on the lesson (show and edit pages), on the course (edit page) and on each module of the builder's outline; `revisions` on the lesson page, only for people who pass `author`, else `null`.

No new permission and no feature flag.

### 11. What the build added

Found while building and checking in the browser; none changes a requirement.

- **A course save looks at the counter before the owner and instructor checks.** `CourseController::update` compares the submitted owner and instructors with the current ones, and refuses a difference from someone who may not make it. An out-of-date form carries the old ones, so a teacher whose manager had changed the owner got "forbidden" and never saw the notice. The controller now compares the counter first, after the `update` permission, and reports the conflict. `UpdateCourse` still checks it under the lock. Someone who sends the current counter and a different owner is refused as before.
- **The forms keep the record they were opened with.** React writes a changed default value into any field the person has not typed in, so after the refused save the untouched fields would have shown the colleague's values. `CourseForm`, `LessonForm` and `ModuleForm` take every starting value from a copy kept in state; the live props go only to the notice and the counter. "Save mine over it" therefore saves the whole form as the person sees it.
- **`EditLockField`** puts the hook, the hidden field and the notice together, so a form adds one element and a create form adds none.
- **A removed outcome comes back as a new one.** Course outcomes have identities, and the server refuses one the course does not have. When the colleague removed an outcome that the form still shows, "Save mine over it" was refused for that reason. The course form now sends an outcome that is no longer in the latest saved course without its identity, so it is created again. The server rule is unchanged.
- **"Load the latest" in the module dialog closes the dialog**, because it is a fresh visit to the outline.
- **The restore dialog** shows the notice with "Reload" when the restore is refused for an out-of-date counter, and disables "Restore".

## Risks / Trade-offs

- ["Save mine over it" discards a colleague's module or course-detail change with no revision to go back to] → The notice says so for those two, the overwritten values are in the audit log, and the course history shows who changed what. Lessons, where the real writing is, keep everything.
- [Fifty revisions of a long lesson take space] → A body is at most 100,000 characters; the cap is one constant; pruning happens on save.
- [A person saves over a conflict out of habit] → The button is not the primary one, and the notice names the colleague and the time.
- [The form's counter and the props disagree after a conflict by design, which is easy to break later] → The hook is the only place that holds it, and a browser task checks that a plain "Save" after a conflict is refused again.
- [The backfill writes one row per existing lesson] → Chunked; on this project that is demo data.
- [An image is now kept for as long as any of 50 revisions names it, so "removed" images linger] → Intended: it is what makes restore whole. The cleanup still removes them once those revisions are pruned or the lesson is deleted.

## Migration Plan

1. Deploy and migrate. Existing courses, modules and lessons start at counter 1; each lesson gets revision 1.
2. A form that was open during the deployment sends no counter and is refused with a field error; reloading fixes it.
3. Rollback drops the two tables and the new columns. Revisions are lost; current content is untouched.

## Open Questions

- Going back in the browser to an edit page after saving shows the form as it was before the save, with the old counter. Its next save is refused with a notice that names the person themselves. That is correct but may surprise; reloading the edit page on a history visit would avoid it.

- Whether 50 is the right number of revisions to keep. It is a constant and can become an organization setting later.

# Proposal: Course builder

## Why

A course can now be described, but it has nothing inside it: no modules and no lessons. Teachers cannot lay out what is taught and in what order, and every later content sub-task needs a lesson to attach to: rich text (2.3), resources (2.5), video (2.6), the learner's player (2.8) and release rules (2.9). This is Phase 2 sub-task 2.2 (CRS-04, CRS-05, and CRS-06 in part).

It builds on `programs-and-courses`, which is merged, and does not depend on the `accounts-and-authentication` change (Phase 1.3).

## What Changes

- **Modules.** A course is divided into ordered modules, each with a title and an optional summary.
- **Lessons.** A module holds ordered lessons. A lesson has:
  - a title and a type: text, video, reading, external link, live session, quiz, assignment or practical activity (CRS-05);
  - an optional estimated time, up to five learning objectives, and guidance for instructors that only staff see;
  - a plain-text body;
  - a web address, required for an external link lesson and not kept for any other type.
- **Activity lessons are placeholders for now.** A live session, quiz, assignment or practical lesson holds its place in the outline and says that its activity is not set up yet. Phases 3 and 4 attach the real session, assessment or assignment. A video lesson likewise has no video until sub-task 2.6.
- **Reordering.** Editors drag modules into a new order, and drag lessons within a module or into another module of the same course. Every move can also be made without dragging: "Move up", "Move down" and "Move to module" controls work by keyboard and with a screen reader (A11Y-05). The new order is saved as one change. If the outline changed in the meantime, the save is refused and the editor is asked to reload.
- **Who may do what.** No new permission. Anyone who may view courses sees the outline and each lesson, including the instructor guidance. Whoever may edit the course's details may edit its outline: its owner and instructors who can author courses, and holders of "manage courses".
- **Pages.** The course page gains an outline with lesson counts and total estimated time. Editors get a builder page for the outline and a form for a lesson; everyone who may view courses gets a lesson page.
- **Deleting.** A lesson can be deleted. Deleting a module deletes its lessons, after a confirmation that says how many. Deleting a course now deletes its outline too.
- **Audit.** Creating, editing and deleting a module or a lesson, and each saved reordering, is recorded in the organization's history under "curriculum".
- **Demo data.** The demo courses get a few modules and lessons.
- **New frontend dependency.** `@dnd-kit/react` and `@dnd-kit/helpers`, for dragging, with `@dnd-kit/dom` and `@dnd-kit/abstract`, which they bring along and the builder imports. The project has no drag-and-drop library today.

**Out of scope:**

- rich text, images and the authoring accessibility checks (2.3; CRS-06 in part, CRS-21);
- attachments and the resource library (2.5), and video addresses, embeds and transcripts (2.6);
- linking a quiz, assignment, practical or live session to its lesson (Phases 3 and 4);
- versions, revision history and edit conflicts on lesson text (2.4), templates and copying (2.7), release rules (2.9);
- anything a learner sees, and lesson progress (2.8). Learners are refused on every page added here;
- the further lesson types of CRS-22, and the target-duration warning and knowledge checks of CRS-24.

## Capabilities

### New Capabilities

- `course-outline`: a course's modules and lessons, lesson types and fields, reordering and its non-drag alternative, who may view and edit the outline, deleting, and keeping modules and lessons inside their course and organization (CRS-04, CRS-05, CRS-06 in part, A11Y-05).

### Modified Capabilities

- `audit-log`: a new requirement that outline changes are audited (AUD-01). No existing requirement changes.

## Impact

- **Database:** two new organization-owned tables, `course_modules` and `lessons`, with composite foreign keys to `courses`. A lesson's module must belong to the lesson's course, enforced by a second composite key.
- **Backend:**
  - models, factories, a `LessonType` enum and outline rules (limits, reorder completeness);
  - Actions to create, update and delete a module and a lesson, and to reorder the outline;
  - `DeleteCourse` also removes the outline;
  - form requests, two controllers and page data classes; `CoursePolicy` is reused as it is;
  - seven `AuditAction` cases in the existing curriculum group.
- **Frontend:** a `course-outline` feature folder, a builder page, lesson create, edit and view pages, an outline card on the course page, en and bn strings, and the two `@dnd-kit` packages.
- **Tests:** outline rules, every Action, the HTTP routes with refusals, the isolation sweep for the new routes and tables, and the audit entries.
- **Docs:** the "Curriculum" section of `docs/architecture.md` gains the outline.
- **Deploy:** run the migration. No permission changes.
- **Shared files with Phase 1.3.** `AuditAction`, the language files, `routes/organization.php` and `docs/architecture.md`. No requirement of one contradicts the other, and this change adds no permission, so the second-factor classification of Phase 1.3 is not affected.

# Proposal: Programs and courses

## Why

Phase 1 gave organizations people, roles, settings and audit, but nothing to teach. There is no course and no program, so nothing in Phases 2 to 6 has anything to attach to: the course builder, batches, assessments and certificates all start from a course. This is Phase 2 sub-task 2.1, the first step of the curriculum (CRS-01 in part, CRS-02 in part, CRS-03).

It does not depend on the `accounts-and-authentication` change (Phase 1.3), which is still being built.

## What Changes

- **Courses.** Staff create, edit and delete courses. A course has:
  - a title and a code that is unique within the organization;
  - a description in plain text, and an ordered list of outcomes;
  - an optional level, a language, an optional category, tags and an estimated duration;
  - prerequisites: other courses of the same organization, with no course depending on itself, directly or through others;
  - one owner and any number of instructors, all active members of the organization.

  Every course is a draft for now. Publishing, review and archiving come with sub-task 2.4.
- **Categories and tags.** Categories are a flat list that managers maintain on their own page. Tags are typed on the course form and shared across the organization.
- **Programs.** Managers create, edit and delete programs. A program has a title, a code, a description, outcomes, an owner and one or more courses in a set order. Each course is required or elective. The program stores how it is taken (in the listed order, or in any order) and what completes it (every required course, plus a chosen number of electives). Nothing evaluates these rules yet; enrollment and completion come in Phases 3 and 5.
- **Who may do what.** Four new permissions in a new "Curriculum" group:
  - "view courses": owner, administrator, training manager, teacher and assessor templates. It shows every course and program of the organization, drafts included;
  - "author courses": owner, administrator, training manager and teacher. It allows creating a course, and editing one you own or instruct;
  - "manage courses": owner, administrator and training manager. It allows editing or deleting any course, changing its owner, and maintaining categories;
  - "manage programs": owner, administrator and training manager.
- **Pages.** Courses and Programs appear in the sidebar for people who may view them: a searchable, filterable course list; course details; create and edit forms; a categories page; and the same set for programs.
- **Audit.** Creating, editing and deleting a course, a category or a program is recorded in the organization's history, in a new "curriculum" area.
- **Demo data.** The demo training center gets a few courses and one program.

**Out of scope:**

- modules, lessons and activities (2.2), rich text (2.3), and the cover image of CRS-02, which comes with images in 2.3;
- the course lifecycle, versions, revision history and edit conflicts (CRS-08, CRS-09, CRS-15; sub-task 2.4), duplicating a course (2.7), and release rules (2.9);
- anything a learner sees: the catalogue and course player are 2.8. Learners are refused on every page added here;
- enforcing prerequisites, sequencing and completion. They are stored only;
- access modes, practice courses and master courses (CRS-11, CRS-16, CRS-23);
- course-level feature flags, which wait for the first module that can be switched per course;
- limiting staff to their branch or to assigned courses through role scopes (ROL-04). Roles still apply to the whole organization.

## Capabilities

### New Capabilities

- `courses`: the course record and its metadata, categories and tags, prerequisites, owner and instructors, who may view, author and manage courses, the course pages, and keeping courses inside their organization (CRS-01 in part, CRS-02 in part).
- `programs`: the program record, its ordered courses, its stored sequencing and completion rules, who manages programs, and keeping programs inside their organization (CRS-03).

### Modified Capabilities

- `audit-log`: a new requirement that curriculum changes are audited (AUD-01). No existing requirement changes.

## Impact

- **Database:** ten new organization-owned tables: `courses`, `course_outcomes`, `course_categories`, `tags`, `course_tags`, `course_prerequisites`, `course_instructors`, `programs`, `program_outcomes`, `program_courses`. Every link between them is a composite foreign key inside one organization.
- **Backend:**
  - models, factories and domain rules (code uniqueness, the prerequisite graph, program composition);
  - Actions to create, update and delete a course, a category and a program;
  - `CoursePolicy` and `ProgramPolicy`, form requests, three controllers and page data classes;
  - four `Permission` cases, a `PermissionGroup` case, `AuditAction` cases and an `AuditActionGroup` case;
  - a list of course languages in `config/lms.php`.
- **Frontend:** `courses` and `programs` feature folders, eight pages, sidebar entries, and en and bn strings.
- **Tests:** domain rules, every Action, the policies for each template including refusals, the HTTP routes, the isolation sweep for the new routes and tables, the permission matrix and the audit entries.
- **Docs:** a "Curriculum" section in `docs/architecture.md`.
- **Deploy:** run the migration, then `lms:sync-permissions` for the new permissions.
- **Shared files with Phase 1.3.** Both changes add lines to `Permission`, `AuditAction`, the language files, `routes/organization.php`, the sidebar and `docs/architecture.md`. No requirement of one contradicts the other; design.md lists where they meet.

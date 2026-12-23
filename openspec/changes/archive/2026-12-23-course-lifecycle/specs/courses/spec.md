# Spec Delta

## MODIFIED Requirements

### Requirement: Course record
The system SHALL let an organization keep courses. A course SHALL have a title, a code, a description in plain text, an optional level, a language, an optional estimated duration in minutes and a status. A new course SHALL be a draft; its other statuses and the moves between them are defined by the course lifecycle. The language SHALL be one of the course languages the platform is configured with, and SHALL default to the organization's default language (CRS-02).

#### Scenario: Course created
- **WHEN** a teacher creates the course "Welding Basics" with code "WLD-101", level "Level 1", language English and a duration of 40 hours
- **THEN** the course is saved as a draft with those details and the teacher as its owner

#### Scenario: Missing title or code
- **WHEN** someone saves a course without a title or without a code
- **THEN** the course is refused with a field error and nothing is saved

#### Scenario: Unknown language
- **WHEN** someone saves a course with a language the platform is not configured with
- **THEN** the course is refused with a field error on the language

### Requirement: Viewing courses
A person holding "view courses" SHALL see every course of the organization, drafts included, in a list that shows each course's status and can be searched by title or code and filtered by category, by status and by "my courses". Archived and retired courses SHALL be left out of the list unless the status filter asks for them. Anyone without the permission, learners included, SHALL be refused on every course page and SHALL be shown no link to them.

#### Scenario: Teacher sees a colleague's draft
- **WHEN** a teacher opens the course list
- **THEN** it includes draft courses owned by other teachers

#### Scenario: My courses
- **WHEN** a teacher filters the list by "my courses"
- **THEN** it shows only the courses the teacher owns or instructs

#### Scenario: Learner refused
- **WHEN** a learner opens the course list or a course page
- **THEN** the request is refused

#### Scenario: Archived course hidden by default
- **WHEN** a teacher opens the course list without a status filter
- **THEN** archived and retired courses are not in it

#### Scenario: Filter by status
- **WHEN** a training manager filters the list by "in review"
- **THEN** it shows the courses that have an open review, including published courses whose changes are in review

### Requirement: Editing courses
While a course is open for editing, a holder of "manage courses" SHALL be able to edit it, and a holder of "author courses" SHALL be able to edit the details of a course they own or instruct. A course that is not open for editing SHALL NOT be edited by anyone. Only the owner or a holder of "manage courses" SHALL change the instructors, and only a holder of "manage courses" SHALL change the owner.

#### Scenario: Instructor edits details
- **WHEN** a teacher who instructs a course changes its description
- **THEN** the change is saved

#### Scenario: Teacher edits a colleague's course
- **WHEN** a teacher sends a change to a course they neither own nor instruct
- **THEN** the request is refused and the course is unchanged

#### Scenario: Instructor changes the instructors
- **WHEN** a teacher who instructs a course, but does not own it, submits a different list of instructors
- **THEN** the request is refused and the instructors are unchanged

#### Scenario: Owner hands the course over
- **WHEN** the owner of a course, holding only "author courses", submits another member as owner
- **THEN** the request is refused and the owner is unchanged

#### Scenario: Course in review
- **WHEN** a holder of "manage courses" sends a change to the details of a course that is in review
- **THEN** the request is refused and the course is unchanged

### Requirement: Deleting courses
The owner of a course, holding "author courses", and any holder of "manage courses" SHALL be able to delete a course that has never been published and is a draft or archived. A course that has a version SHALL NOT be deleted by anyone: it is archived or retired instead (IMP-07). A course that is in a program, or that another course names as a prerequisite, SHALL NOT be deleted: the request SHALL be refused with a message naming what still uses it.

#### Scenario: Draft deleted
- **WHEN** an owner deletes a course that nothing else uses
- **THEN** the course, its outcomes, its tag links, its instructors and its own prerequisites are gone

#### Scenario: Course used as a prerequisite
- **WHEN** someone deletes "Welding Basics" while "Advanced Welding" names it as a prerequisite
- **THEN** the deletion is refused with a message that another course requires it, and nothing changes

#### Scenario: Course in a program
- **WHEN** someone deletes a course that is in a program
- **THEN** the deletion is refused with a message naming the program, and nothing changes

#### Scenario: Published course
- **WHEN** an owner or a holder of "manage courses" deletes a course that has a version
- **THEN** the deletion is refused with a message that a published course is archived or retired instead, and nothing changes

#### Scenario: Course in review
- **WHEN** someone deletes a never-published course that is in review
- **THEN** the deletion is refused until the review is withdrawn or decided

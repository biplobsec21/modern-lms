# courses Specification

## Purpose

An organization's courses: their descriptive details, categories, tags, prerequisites, owner and instructors, who may view, author and manage them, and how they stay inside their organization (CRS-01, CRS-02). Course content, publishing and the learner's view belong to other capabilities.

## Requirements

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

### Requirement: Course code is unique within its organization
A course code SHALL be unique within its organization, ignoring case and surrounding spaces. Two organizations SHALL be able to use the same code.

#### Scenario: Duplicate code
- **WHEN** someone creates a course with code " wld-101 " in an organization that already has "WLD-101"
- **THEN** the course is refused with a field error on the code

#### Scenario: Same code in another organization
- **WHEN** two organizations each create a course with code "WLD-101"
- **THEN** both courses are saved

### Requirement: Course outcomes
A course SHALL hold an ordered list of outcome statements. Editing SHALL be able to add, reword, reorder and remove outcomes, and an outcome that is only reworded or moved SHALL keep its identity, so that later records can refer to it (CRS-02).

#### Scenario: Outcomes saved in order
- **WHEN** an owner saves a course with the outcomes "Identify welding hazards" and "Strike and hold an arc", in that order
- **THEN** the course page lists the two outcomes in that order

#### Scenario: Outcome reworded
- **WHEN** an owner changes the wording of the first outcome and saves
- **THEN** the outcome keeps its identifier and shows the new wording

### Requirement: Categories
An organization SHALL keep a flat list of course categories, each with a name that is unique within the organization, ignoring case. A course SHALL belong to at most one category. Only holders of "manage courses" SHALL create, rename or delete categories. Deleting a category SHALL leave its courses without a category.

#### Scenario: Category deleted
- **WHEN** a training manager deletes the category "Construction" while two courses are in it
- **THEN** the category is gone and both courses remain, with no category

#### Scenario: Duplicate category name
- **WHEN** a training manager creates the category "construction" in an organization that already has "Construction"
- **THEN** the category is refused with a field error on the name

#### Scenario: Teacher cannot manage categories
- **WHEN** a teacher sends a request to create, rename or delete a category
- **THEN** the request is refused and nothing changes

### Requirement: Tags
A course SHALL carry up to ten tags. A tag SHALL be a short label shared by the courses of one organization, matched ignoring case, and SHALL be created the first time a course uses it. The course form SHALL suggest the tags the organization's courses already use.

#### Scenario: New and existing tags
- **WHEN** someone saves a course with the tags "safety" and "Workshop" in an organization where another course is tagged "Safety"
- **THEN** both courses share the one tag "Safety", and "Workshop" is a new tag on this course

#### Scenario: Another organization's tags
- **WHEN** someone opens the course form in organization B
- **THEN** no tag used only in organization A is suggested

### Requirement: Prerequisites
A course SHALL be able to name other courses of the same organization as prerequisites. A course SHALL NOT be its own prerequisite, directly or through other courses. Prerequisites are recorded only: this capability does not stop anyone from enrolling or studying (CRS-02).

#### Scenario: Prerequisite added
- **WHEN** an owner makes "Welding Basics" a prerequisite of "Advanced Welding"
- **THEN** the page of "Advanced Welding" lists "Welding Basics" as a prerequisite

#### Scenario: Circular prerequisites
- **WHEN** "Welding Basics" is a prerequisite of "Advanced Welding" and someone makes "Advanced Welding" a prerequisite of "Welding Basics"
- **THEN** the save is refused with a field error on the prerequisites and nothing changes

#### Scenario: Course of another organization
- **WHEN** someone submits a course of organization A as a prerequisite of a course in organization B
- **THEN** the save is refused and nothing changes

### Requirement: Owner and instructors
A course SHALL have exactly one owner and any number of instructors. The owner SHALL be an active member of the organization who may author or manage courses. An instructor SHALL be an active member who may view courses. Ownership or instruction SHALL give nothing to a person who is no longer an active member, and the course page SHALL then show that the course needs a new owner (CRS-02).

#### Scenario: Learner as instructor
- **WHEN** someone names a member who holds only the learner role as an instructor
- **THEN** the save is refused with a field error on the instructors

#### Scenario: Owner leaves the organization
- **WHEN** the owner of a course is removed from the organization
- **THEN** the course remains, its page says it has no current owner, and the former owner cannot open it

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

### Requirement: Creating courses
A person holding "author courses" or "manage courses" SHALL be able to create a course. The creator SHALL become its owner, unless they hold "manage courses" and name another eligible member.

#### Scenario: Teacher names another owner
- **WHEN** a teacher creates a course and submits another member as its owner
- **THEN** the course is refused and nothing is saved

#### Scenario: Manager creates for a teacher
- **WHEN** a training manager creates a course and names a teacher as its owner
- **THEN** the course is saved with that teacher as owner

#### Scenario: Assessor cannot create
- **WHEN** an assessor sends a request to create a course
- **THEN** the request is refused and nothing is saved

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

### Requirement: Courses stay within their organization
The system SHALL address a course and a category by its public identifier inside its organization's address, and SHALL answer "not found" for one that belongs to another organization, whatever permissions the person holds elsewhere. Page data SHALL hold nothing of another organization's courses, categories, tags or members (journey 11.1).

#### Scenario: Another organization's course
- **WHEN** an owner of organization B requests, edits or deletes a course of organization A through organization B's address
- **THEN** the response is "not found" and the course is unchanged

#### Scenario: Outsider cannot discover a draft
- **WHEN** a person who is not a member of organization A opens the address of a draft course of organization A
- **THEN** the response is "not found"

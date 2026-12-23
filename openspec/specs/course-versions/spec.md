# course-versions Specification

## Purpose

Covers the numbered copies of a course made each time it is published: what a version holds, that it never changes, how staff read it, and what is kept so that it stays readable.

## Requirements

### Requirement: A version is made at each publication
Each publication SHALL create one version of the course, numbered 1, 2, 3 and so on within the course, with the person who published it, the time and the note given. The course itself SHALL remain the working copy, and SHALL name its latest version (CRS-09).

#### Scenario: Second publication
- **WHEN** a course with version 1 is edited and published again
- **THEN** it has versions 1 and 2, and version 2 is its latest

#### Scenario: Publication refused
- **WHEN** a publication is refused by the checks
- **THEN** no version is created

### Requirement: What a version holds
A version SHALL hold a copy, as they were at publication, of the course's title, code, description, level, language, estimated duration, category name and outcomes, and of every module and lesson in order, with each lesson's title, type, estimated time, objectives, body, instructor guidance and address.

#### Scenario: Copy of the outline
- **WHEN** a course with two modules and five lessons is published
- **THEN** the version holds those two modules and five lessons in the same order, with the same content

### Requirement: A version never changes
Nothing SHALL change or delete a version once it exists. Editing the course, its modules or its lessons, deleting a lesson, and suspending, archiving or retiring the course SHALL leave every version as it was (CRS-09).

#### Scenario: Lesson edited after publication
- **WHEN** a lesson's body is rewritten after version 1 was published
- **THEN** version 1 still shows the body as it was at publication

#### Scenario: Lesson deleted after publication
- **WHEN** a lesson that is in version 1 is deleted from the course
- **THEN** version 1 still holds that lesson

### Requirement: Lessons keep their identity across versions
Each lesson and module in a version SHALL carry a key that is the same in every version that holds the same lesson or module of the course, so that a learner's place and progress can later be carried from one version to the next (CRS-09, ENR-08).

#### Scenario: Same lesson in two versions
- **WHEN** a lesson is in version 1, is edited, and is in version 2
- **THEN** it has the same key in both versions

#### Scenario: New lesson
- **WHEN** a lesson is added after version 1 and published in version 2
- **THEN** its key appears in version 2 only

### Requirement: Reading versions
A person who may view courses SHALL see a course's versions on the course page, newest first, each with its number, who published it, when, and the note, and SHALL be able to open a version and each of its lessons as they were at publication. Instructor guidance in a version SHALL be shown only to people who may view courses. Anyone else SHALL be refused.

#### Scenario: Old version opened
- **WHEN** an assessor opens version 1 of a course whose latest version is 3
- **THEN** the page shows the outline and lesson content of version 1, marked as an earlier version, with no control to change it

#### Scenario: Learner refused
- **WHEN** a learner opens a version page
- **THEN** the request is refused

### Requirement: Unpublished changes
The course page SHALL say whether the working copy differs from the latest version in anything a version holds. A course with no version SHALL be shown as never published.

#### Scenario: Edited after publication
- **WHEN** a lesson of a published course is edited
- **THEN** the course page says the course has unpublished changes

#### Scenario: Just published
- **WHEN** a course has just been published
- **THEN** the course page says the published version is up to date

#### Scenario: Change that is undone
- **WHEN** a lesson title is changed and then changed back
- **THEN** the course page says the published version is up to date

### Requirement: Images of a version are kept
An image used by a lesson in any version SHALL be kept and SHALL be shown, with that version, to people who may view the course, even after it is taken out of the working copy or its lesson is deleted (RES-07).

#### Scenario: Image removed from the working copy
- **WHEN** an image that version 1 uses is taken out of the lesson and the file cleanup runs
- **THEN** the image is kept, and version 1 still shows it

### Requirement: Versions stay within their organization
A version, its modules, its lessons and its images SHALL belong to the organization of its course. A request for a version through another organization's address SHALL be answered "not found" (TEN-02).

#### Scenario: Another organization
- **WHEN** an owner of organization B requests a version of a course of organization A through organization B's address
- **THEN** the request is answered "not found"

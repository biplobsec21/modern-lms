# course-lifecycle Specification

## Purpose

Covers the life of a course: its statuses and the moves between them, review before publication, the checks a course must pass to be published, who may make each move, and the record of those moves.

## Requirements

### Requirement: Course statuses
A course SHALL be in exactly one of these statuses: draft, in review, published, suspended, archived or retired. A new course SHALL be a draft. Only the moves this capability defines SHALL change a status; any other change of status SHALL be refused and SHALL leave the course as it was (CRS-08).

#### Scenario: New course
- **WHEN** a teacher creates a course
- **THEN** it is a draft

#### Scenario: Move that does not exist
- **WHEN** a request tries to move a draft course straight to suspended, or a retired course to any other status
- **THEN** the request is refused and the status is unchanged

### Requirement: Publish courses permission
The catalogue SHALL hold the permission "publish courses", held by the owner, administrator and training manager templates. Publishing, sending a course back from review, suspending, resuming, archiving, restoring and retiring SHALL each need it. Holding it SHALL NOT by itself allow editing a course.

#### Scenario: Teacher cannot publish
- **WHEN** a teacher who owns a course sends a request to publish, suspend, archive or retire it
- **THEN** each request is refused and the course is unchanged

#### Scenario: Training manager publishes
- **WHEN** a training manager publishes a draft course that passes the checks
- **THEN** the course is published

### Requirement: Publication checks
A course SHALL be ready for publication only when it has a description, at least one outcome, an owner who is an active member, at least one module, no module without a lesson, a body in every text and reading lesson, and no image that is still being checked or failed its check. Each missing item SHALL be reported by name. Publishing and submitting for review SHALL be refused while any is missing (CRS-08).

#### Scenario: Empty module
- **WHEN** someone publishes a course whose module "Practice" has no lesson
- **THEN** the request is refused, the report names the module, and nothing changes

#### Scenario: Text lesson without a body
- **WHEN** someone submits for review a course whose text lesson "Workshop rules" has no body
- **THEN** the request is refused and the report names the lesson

#### Scenario: Image not yet clean
- **WHEN** someone publishes a course in which a lesson's image is still being checked
- **THEN** the request is refused and the report names the lesson

#### Scenario: Ready
- **WHEN** a course has every required item
- **THEN** the report lists nothing that blocks publication

### Requirement: Publication warnings
The publication report SHALL also list, without blocking, the number of lessons whose activity is not set up yet and the number of lessons with open accessibility problems. The person publishing or submitting SHALL see the report before confirming.

#### Scenario: Placeholder quiz
- **WHEN** a course that is otherwise ready holds a quiz lesson that is not set up yet
- **THEN** the report warns about one lesson, and the course can still be published

### Requirement: Submitting for review
A person who may edit a course SHALL be able to submit it for review, with an optional note of at most 500 characters, when it is a draft, or when it is published or suspended and has unpublished changes, and it passes the publication checks. A draft SHALL become "in review". A course SHALL have at most one open review.

#### Scenario: Draft submitted
- **WHEN** a teacher submits their ready draft course with the note "Please check module 2"
- **THEN** the course is in review, and the review shows the teacher, the time and the note

#### Scenario: Published course with changes
- **WHEN** a teacher submits a published course whose working copy has changed
- **THEN** the course stays published, with its current version unchanged, and has an open review

#### Scenario: Already in review
- **WHEN** someone submits a course that already has an open review
- **THEN** the request is refused

#### Scenario: Nothing changed
- **WHEN** someone submits a published course whose working copy equals its latest version
- **THEN** the request is refused with a message that there is nothing to publish

### Requirement: Withdrawing a review
The person who submitted a course, and anyone who may edit it, SHALL be able to withdraw its open review. A course that was in review SHALL become a draft again; a published or suspended course SHALL keep its status.

#### Scenario: Withdrawn
- **WHEN** a teacher withdraws the review of their course that is in review
- **THEN** the course is a draft and can be edited again

### Requirement: Sending a course back
A holder of "publish courses" SHALL be able to send a course with an open review back with a note of at most 500 characters, which is required. The review SHALL close as "changes requested" with the note, and the course SHALL be open for editing again in the status it would have without the review.

#### Scenario: Changes requested
- **WHEN** a training manager sends a course in review back with the note "Add an assessment to module 3"
- **THEN** the course is a draft, and its history shows who sent it back, when, and the note

#### Scenario: No note
- **WHEN** a training manager sends a course back without a note
- **THEN** the request is refused with a field error on the note

### Requirement: Publishing
A holder of "publish courses" SHALL be able to publish a course that is a draft, in review, published or suspended, with an optional note of at most 500 characters, when it passes the publication checks and its working copy differs from its latest version. Publishing SHALL create the next version, close an open review as approved, and make a draft or in-review course published. A suspended course SHALL stay suspended.

#### Scenario: First publication
- **WHEN** a training manager publishes a draft course
- **THEN** the course is published and has version 1

#### Scenario: Review approved
- **WHEN** a training manager publishes a course that is in review
- **THEN** the course is published, and its review is closed as approved by the training manager

#### Scenario: Suspended course corrected
- **WHEN** a training manager publishes a suspended course after its content was corrected
- **THEN** the course has a new version and is still suspended

#### Scenario: Nothing to publish
- **WHEN** someone publishes a published course whose working copy equals its latest version
- **THEN** the request is refused and no version is created

### Requirement: Suspending and resuming
A holder of "publish courses" SHALL be able to suspend a published course, with a reason of at most 500 characters, which is required, and to resume a suspended course. Suspending is how a course is unpublished: its versions are kept and it stays open for editing (CRS-01).

#### Scenario: Suspended with a reason
- **WHEN** an administrator suspends a published course with the reason "Safety content under review"
- **THEN** the course is suspended and its history shows the reason

#### Scenario: Resumed
- **WHEN** an administrator resumes a suspended course
- **THEN** the course is published

### Requirement: Archiving and restoring
A holder of "publish courses" SHALL be able to archive a course that is a draft, published or suspended and has no open review, and to restore an archived course. A restored course that was never published SHALL be a draft. A restored course that has versions SHALL be suspended, so that making it available again is a step of its own (CRS-01, IMP-06).

#### Scenario: Published course archived and restored
- **WHEN** a training manager archives a published course and later restores it
- **THEN** the course is suspended, with all its versions

#### Scenario: Draft archived and restored
- **WHEN** a training manager archives a draft course and later restores it
- **THEN** the course is a draft

#### Scenario: Open review
- **WHEN** someone archives a course that has an open review
- **THEN** the request is refused

### Requirement: Retiring
A holder of "publish courses" SHALL be able to retire a course that has at least one version and is published, suspended or archived, with a reason of at most 500 characters, which is required. A retired course SHALL keep its versions and SHALL never change status again.

#### Scenario: Retired
- **WHEN** an owner retires a suspended course with the reason "Replaced by WLD-102"
- **THEN** the course is retired, its versions can still be read, and no move is offered for it

#### Scenario: Never published
- **WHEN** someone retires a course that has no version
- **THEN** the request is refused

### Requirement: Open for editing
A course SHALL be open for editing only while it is a draft, published or suspended and has no open review. While it is not, every change to its details, instructors, modules, lessons, lesson bodies and lesson images SHALL be refused, and no control to make one SHALL be shown.

#### Scenario: In review
- **WHEN** a teacher sends a change to a lesson of their course that is in review
- **THEN** the request is refused and the lesson is unchanged

#### Scenario: Archived
- **WHEN** a holder of "manage courses" opens an archived course
- **THEN** the page shows no control to edit it, and a change sent anyway is refused

#### Scenario: Published
- **WHEN** a teacher edits a lesson of their published course
- **THEN** the change is saved to the working copy and the published version is unchanged

### Requirement: Publication history
The course page SHALL show the course's history, newest first, to anyone who may edit the course or holds "publish courses": each submission, withdrawal, sending back, publication with its version number, suspension, resumption, archiving, restoring and retiring, with who did it, when, and the note or reason given; and each change to the course's details, with who made it, when, and which parts changed, without the values (CRS-15).

#### Scenario: Owner reads the history
- **WHEN** the owner of a course that was submitted, sent back, submitted again and published opens its page
- **THEN** the history lists those four steps in reverse order with the person, the time and each note

#### Scenario: Viewer without edit rights
- **WHEN** an assessor opens the course page
- **THEN** the page shows the status and no history

#### Scenario: Details changed
- **WHEN** a training manager changes a course's owner and its prerequisites
- **THEN** the history shows one entry with the manager, the time, and "owner" and "prerequisites" as what changed

#### Scenario: Details saved without a change
- **WHEN** someone saves the course's details without changing anything
- **THEN** the history gains no entry

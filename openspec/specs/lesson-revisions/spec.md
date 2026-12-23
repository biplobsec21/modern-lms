# lesson-revisions Specification

## Purpose

Keeps every saved state of a lesson so that the people who write a course can see how a lesson changed, who changed it, and bring an earlier state back.

## Requirements

### Requirement: A revision is kept at every change
Creating a lesson, and every save that changes a lesson, SHALL keep a revision of the lesson as it was saved, numbered 1, 2, 3 and so on within the lesson, with the person who saved it and the time. A save that changes nothing SHALL keep no revision (CRS-15).

#### Scenario: Lesson created and edited
- **WHEN** a teacher creates a lesson and later changes its body
- **THEN** the lesson has revisions 1 and 2, each with the teacher's name and the time

#### Scenario: Nothing changed
- **WHEN** a teacher saves the lesson form without changing anything
- **THEN** no revision is added

### Requirement: What a revision holds
A revision SHALL hold the lesson's title, type, estimated time, objectives, body, instructor guidance and address as they were saved. Changing or deleting later revisions SHALL NOT change an earlier one.

#### Scenario: Earlier text kept
- **WHEN** a lesson's body is rewritten three times
- **THEN** revision 1 still holds the first body

### Requirement: Lessons that existed before
A lesson that existed before revisions were kept SHALL have a revision 1 holding the lesson as it was, with no person named.

#### Scenario: Older lesson
- **WHEN** a person who writes the course opens a lesson created before this capability
- **THEN** its list shows revision 1 without a name

### Requirement: Reading revisions
A person who writes the course (a holder of "manage courses", or a holder of "author courses" who owns or instructs it) SHALL see a lesson's revisions on the lesson page, newest first, each with its number, who saved it and when, and SHALL be able to open any revision read-only. The newest SHALL be marked as current. Anyone else SHALL NOT see the list and SHALL be refused on a revision page (CRS-15).

#### Scenario: Owner reads an old revision
- **WHEN** the owner of a course opens revision 2 of a lesson that has five revisions
- **THEN** the page shows the lesson as it was saved in revision 2, marked as an earlier revision, with no control to edit it

#### Scenario: Viewer without edit rights
- **WHEN** an assessor opens the lesson page, or the address of one of its revisions
- **THEN** the lesson page shows no revisions and the revision address is refused

### Requirement: Restoring a revision
A person who may edit the lesson SHALL be able to restore a revision while the course is open for editing. Restoring SHALL save the revision's content as the lesson's current content and as a new, newest revision that says which revision it was restored from. The revisions in between SHALL be kept. Restoring the current revision SHALL be refused.

#### Scenario: Restored
- **WHEN** a teacher restores revision 2 of a lesson whose newest revision is 5
- **THEN** the lesson holds the content of revision 2, and has a revision 6 marked as restored from revision 2

#### Scenario: Course not open for editing
- **WHEN** someone restores a revision of a lesson whose course is in review, archived or retired
- **THEN** the request is refused and the lesson is unchanged

#### Scenario: Restore is recorded
- **WHEN** a teacher restores a revision
- **THEN** the organization's audit history records the lesson's update by the teacher, and that it was restored from that revision

### Requirement: At most 50 revisions
A lesson SHALL keep its 50 newest revisions. When a save would make a 51st, the oldest SHALL be removed. Revision numbers SHALL never be reused.

#### Scenario: Fifty-first save
- **WHEN** a lesson with revisions 1 to 50 is changed again
- **THEN** it has revisions 2 to 51

### Requirement: Images of a revision are kept
An image used by any kept revision of a lesson SHALL be kept and SHALL be shown with that revision to the people who may read it, even after it is taken out of the lesson's current body. A restored revision SHALL show its images.

#### Scenario: Image removed, then the revision restored
- **WHEN** an image is removed from a lesson, the file cleanup runs, and the earlier revision that used the image is restored
- **THEN** the lesson shows the image again

### Requirement: Revisions go with their lesson
Deleting a lesson, its module or its never-published course SHALL delete the lesson's revisions. A published version of the course SHALL still hold the lesson as it was published. Revisions SHALL belong to the organization of their lesson, and a request for one through another organization's address SHALL be answered "not found" (TEN-02).

#### Scenario: Lesson deleted
- **WHEN** a lesson with four revisions is deleted
- **THEN** its revisions are gone, and images that only they used become unused

#### Scenario: Another organization
- **WHEN** an owner of organization B requests a revision of a lesson of organization A through organization B's address
- **THEN** the request is answered "not found"

# edit-conflicts Specification

## Purpose

Makes sure one person's saved work is never silently overwritten by someone who started from an older copy: how such a save is detected, what the person is told, and what they may choose.

## Requirements

### Requirement: A change counter on editable records
A course's details, each module and each lesson SHALL carry a change counter that starts at 1 and increases by one with every save that changes the record. A save that changes nothing SHALL leave it as it is.

#### Scenario: Lesson edited
- **WHEN** a teacher changes the body of a lesson whose counter is 3 and saves
- **THEN** the lesson's counter is 4

#### Scenario: Nothing changed
- **WHEN** a teacher saves a lesson form without changing anything
- **THEN** the lesson's counter is unchanged

### Requirement: A save based on an out-of-date copy is refused
An edit form SHALL send the counter of the record as it was loaded. When the stored counter is different at the time of saving, the save SHALL be refused, nothing SHALL be changed, and no audit entry SHALL be recorded. A save without a counter SHALL be refused as invalid.

#### Scenario: Two teachers edit the same lesson
- **WHEN** two teachers open the same lesson, the first saves a change, and then the second saves a different change
- **THEN** the second save is refused and the lesson holds the first teacher's change

#### Scenario: Two managers edit the same course details
- **WHEN** two managers open the same course's edit page, the first saves, and then the second saves
- **THEN** the second save is refused and the course holds the first manager's change

#### Scenario: Module renamed by two people
- **WHEN** two editors open the rename dialog of the same module, the first saves "Basics", and then the second saves "Introduction"
- **THEN** the second save is refused and the module is called "Basics"

#### Scenario: Counter left out
- **WHEN** a request saves a lesson without the counter
- **THEN** it is refused with a field error and nothing changes

### Requirement: What the person is told
After a refused save the form SHALL keep everything the person entered and SHALL say that the record was changed by someone else since it was opened, with when it was changed, and with who changed it where that is known. Focus SHALL move to that message, and a screen reader SHALL announce it (A11Y-13).

#### Scenario: Lesson conflict names the colleague
- **WHEN** a teacher's save of a lesson is refused because a colleague saved it two minutes earlier
- **THEN** the form still holds the teacher's text, and a message says the colleague changed the lesson and when

### Requirement: The person chooses what happens next
With the message the form SHALL offer three things: open the latest saved state in another tab, load the latest and give up their own changes, and save their own changes over the latest. Saving over SHALL succeed only against the state the person was just told about: if the record changed again in the meantime, it SHALL be refused again.

#### Scenario: Load the latest
- **WHEN** the teacher chooses to load the latest
- **THEN** the form shows the colleague's saved lesson and the teacher's unsaved changes are gone

#### Scenario: Save over
- **WHEN** the teacher chooses to save their own changes over the latest
- **THEN** the lesson holds the teacher's changes, and its counter has increased by one

#### Scenario: Changed again
- **WHEN** the teacher chooses to save over, but a third person saved the lesson after the message appeared
- **THEN** the save is refused again with a new message

### Requirement: Conflicts never weaken other checks
A refused save for an out-of-date copy SHALL NOT skip any other rule. A person who may not edit the record, and a course that is not open for editing, SHALL be refused as before, whatever counter is sent.

#### Scenario: Course in review
- **WHEN** a teacher sends a lesson save with the current counter while the course is in review
- **THEN** the save is refused because the course is not open for editing

#### Scenario: Not allowed to edit
- **WHEN** an assessor sends a lesson save with the current counter
- **THEN** the request is refused

#### Scenario: Owner changed meanwhile
- **WHEN** a manager changes a course's owner while an instructor who may not change the owner has the course form open, and the instructor then saves
- **THEN** the instructor is told that someone else changed the course, and is not told that they may not change the owner

#### Scenario: Different owner with the current counter
- **WHEN** someone who may not change a course's owner sends a save with the current counter and a different owner
- **THEN** the request is refused

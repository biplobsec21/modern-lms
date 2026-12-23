# Spec Delta

## MODIFIED Requirements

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

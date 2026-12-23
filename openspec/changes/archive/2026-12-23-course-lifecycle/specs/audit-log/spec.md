# Spec Delta

## ADDED Requirements

### Requirement: Course lifecycle steps are audited
The system SHALL record an entry in the organization's audit history when a course is submitted for review, when a review is withdrawn, when a course is sent back, published, suspended, resumed, archived, restored or retired. The entry SHALL name the course, the status before and after, the version number for a publication, and the note or reason given. A refused move SHALL leave no entry (AUD-01, AUD-02).

#### Scenario: Published
- **WHEN** a training manager publishes a course that is in review as version 2 with the note "Updated safety module"
- **THEN** one entry records the training manager, the course, the status from "in review" to "published", version 2 and the note

#### Scenario: Suspended
- **WHEN** an administrator suspends a course with a reason
- **THEN** one entry records the administrator, the course, the status before and after, and the reason

#### Scenario: Refused move
- **WHEN** a publication is refused by the checks
- **THEN** no entry is recorded

# Spec Delta

## ADDED Requirements

### Requirement: Curriculum changes are audited
The system SHALL record an entry in the organization's audit history when a course, a course category or a program is created, edited or deleted. The entry SHALL name the record. For an edit it SHALL hold what changed: short values before and after, people, tags, prerequisites and courses as added and removed, and long text only as "changed". A save that changes nothing, and a refused request, SHALL leave no entry (AUD-01, AUD-02).

#### Scenario: Course edited
- **WHEN** an owner changes a course's level from "Level 1" to "Level 2", adds an instructor and rewrites the description
- **THEN** one entry records the owner as actor, the course as subject, the level before and after, the instructor added by name, and that the description changed, without the description text

#### Scenario: Program edited
- **WHEN** a training manager adds a course to a program and makes another course elective
- **THEN** one entry records the manager, the program, the course added and the course whose requirement changed

#### Scenario: Category deleted
- **WHEN** a training manager deletes a category
- **THEN** one entry records the manager and the category by name

#### Scenario: Refused deletion
- **WHEN** deleting a course is refused because a program contains it
- **THEN** no entry is recorded

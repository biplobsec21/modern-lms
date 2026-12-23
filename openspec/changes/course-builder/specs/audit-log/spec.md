# Spec Delta

## ADDED Requirements

### Requirement: Course outline changes are audited
The system SHALL record an entry in the organization's audit history when a module or a lesson is created, edited or deleted, and when a new order of a course's outline is saved. The entry SHALL name the course and the module or lesson. For an edit it SHALL hold short values before and after, and long text only as "changed". A save that changes nothing, and a refused request, SHALL leave no entry (AUD-01, AUD-02).

#### Scenario: Lesson edited
- **WHEN** an editor changes a lesson's type from text to reading and rewrites its body
- **THEN** one entry records the editor, the lesson and its course, the type before and after, and that the body changed, without the body text

#### Scenario: Module deleted
- **WHEN** an editor deletes a module that holds three lessons
- **THEN** one entry records the editor, the module, its course and that three lessons were deleted with it

#### Scenario: Outline reordered
- **WHEN** an editor moves a lesson to another module and saves
- **THEN** one entry records the editor and the course, and names the lesson with the module it left and the module it joined

#### Scenario: Refused order
- **WHEN** a stale order is refused
- **THEN** no entry is recorded

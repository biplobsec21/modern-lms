# Spec Delta

## MODIFIED Requirements

### Requirement: Editing the outline
While a course is open for editing, a person who may edit its details SHALL be able to add, edit, reorder and delete its modules and lessons. Anyone else SHALL be refused, and SHALL be shown no control to do so.

#### Scenario: Instructor edits a lesson
- **WHEN** a teacher who instructs a course changes the body of one of its lessons
- **THEN** the change is saved

#### Scenario: Teacher edits a colleague's outline
- **WHEN** a teacher sends a new module, a lesson change or a new order to a course they neither own nor instruct
- **THEN** each request is refused and the outline is unchanged

#### Scenario: Course not open for editing
- **WHEN** someone sends a new module, a lesson change or a new order to a course that is in review, archived or retired
- **THEN** each request is refused and the outline is unchanged

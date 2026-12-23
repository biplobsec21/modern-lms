# Spec Delta

## MODIFIED Requirements

### Requirement: Lessons
A module SHALL hold lessons in a set order, at most 100. A lesson SHALL have a title, a type, an optional estimated time in minutes, up to five learning objectives, a rich-text body and guidance for instructors. A new lesson SHALL be placed last in its module (CRS-04, CRS-06).

#### Scenario: Lesson added
- **WHEN** an editor adds the text lesson "Workshop rules" with an estimated time of 20 minutes and two objectives to a module
- **THEN** the lesson is the last one in that module and its page shows the type, the time and the objectives in order

#### Scenario: Lesson without a title
- **WHEN** an editor saves a lesson without a title
- **THEN** the lesson is refused with a field error and nothing is saved

#### Scenario: Too many objectives
- **WHEN** an editor saves a lesson with six objectives
- **THEN** the lesson is refused with a field error on the objectives

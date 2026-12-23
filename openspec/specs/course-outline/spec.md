# course-outline Specification

## Purpose

The inside of a course: its ordered modules and their ordered lessons, the type and fields of a lesson, how the order is changed, who may view and edit the outline, and how modules and lessons stay inside their course and organization (CRS-04, CRS-05, CRS-06). Rich text, attached resources, video, linked activities and the learner's view belong to other capabilities.

## Requirements

### Requirement: Modules
A course SHALL be divided into modules in a set order. A module SHALL have a title and an optional plain-text summary. A course SHALL hold at most 50 modules. A new module SHALL be placed last (CRS-04).

#### Scenario: Module added
- **WHEN** an editor adds the module "Getting started" to a course that has two modules
- **THEN** the outline shows three modules with "Getting started" last

#### Scenario: Module without a title
- **WHEN** an editor saves a module without a title
- **THEN** the module is refused with a field error and nothing is saved

#### Scenario: Too many modules
- **WHEN** an editor adds a module to a course that already has 50
- **THEN** the module is refused with a message and nothing is saved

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

### Requirement: Lesson types
A lesson SHALL have exactly one type: text, video, reading, external link, live session, quiz, assignment or practical activity. An editor SHALL be able to change the type of a lesson. A live session, quiz, assignment or practical lesson SHALL hold its place in the outline and state that its activity is not set up yet (CRS-05).

#### Scenario: Unknown type
- **WHEN** someone saves a lesson with a type that is not one of the eight
- **THEN** the lesson is refused with a field error on the type

#### Scenario: Activity lesson
- **WHEN** an editor adds a quiz lesson
- **THEN** the outline lists it as a quiz, and its page says the quiz is not set up yet

### Requirement: External link lessons
An external link lesson SHALL have a web address that starts with "http://" or "https://". A lesson of any other type SHALL NOT keep a web address: changing the type away from external link SHALL remove it.

#### Scenario: Link missing
- **WHEN** an editor saves an external link lesson without an address
- **THEN** the lesson is refused with a field error on the address

#### Scenario: Unsafe address
- **WHEN** an editor saves an external link lesson whose address starts with "javascript:"
- **THEN** the lesson is refused with a field error on the address

#### Scenario: Type changed
- **WHEN** an editor changes an external link lesson into a text lesson
- **THEN** the lesson keeps its title and body and no longer has an address

### Requirement: Reordering the outline
An editor SHALL be able to change the order of a course's modules, the order of the lessons in a module, and the module a lesson is in, within the same course. The new order SHALL be saved as one change and SHALL be what every later page shows. A lesson SHALL NOT be moved into another course (CRS-04).

#### Scenario: Lesson moved to another module
- **WHEN** an editor moves the second lesson of module A to the top of module B and saves
- **THEN** module A no longer lists the lesson, and module B lists it first

#### Scenario: Modules reordered
- **WHEN** an editor moves the last module to the top and saves
- **THEN** the course page lists that module first, with its lessons in their own order

#### Scenario: Module of another course
- **WHEN** someone submits an order that places a lesson in a module of another course
- **THEN** the save is refused and nothing changes

### Requirement: Reordering without dragging
Every change of order that can be made by dragging SHALL also be available through controls that work by keyboard and with a screen reader: moving a module or a lesson up or down, and moving a lesson to another module. Each move SHALL be announced, and focus SHALL stay on the item that moved (A11Y-05).

#### Scenario: Keyboard only
- **WHEN** an editor using only the keyboard moves a lesson down one place and then to another module
- **THEN** both moves are saved, each is announced, and focus stays on that lesson's controls

### Requirement: A stale order is refused
A saved order SHALL name every module and every lesson of the course exactly once. When the outline has changed since the editor loaded it, so that the submitted order no longer matches, the system SHALL refuse the save with a message asking the editor to reload, and SHALL change nothing.

#### Scenario: Lesson deleted meanwhile
- **WHEN** one editor deletes a lesson and another, still looking at the old outline, saves a new order that includes it
- **THEN** the second save is refused with a message to reload, and the outline is as the first editor left it

### Requirement: Viewing the outline
A person who may view courses SHALL see a course's outline on the course page, with each module's lessons, each lesson's type and estimated time, the number of lessons and the total estimated time, and SHALL be able to open each lesson. Instructor guidance SHALL be shown only to people who may view courses. Anyone else, learners included, SHALL be refused.

#### Scenario: Assessor views a lesson
- **WHEN** an assessor opens a lesson of a course
- **THEN** the lesson page shows its body, objectives and instructor guidance, and no control to change it

#### Scenario: Totals
- **WHEN** a course has three lessons of 20, 30 and 40 minutes and one with no time
- **THEN** the course page says four lessons and 1 hour 30 minutes

#### Scenario: Learner refused
- **WHEN** a learner opens a lesson page or the builder
- **THEN** the request is refused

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

### Requirement: Deleting modules and lessons
An editor SHALL be able to delete a lesson, and to delete a module together with its lessons after a confirmation that states how many lessons it holds. The remaining modules and lessons SHALL keep their order. Deleting a course SHALL delete its modules and lessons.

#### Scenario: Module with lessons deleted
- **WHEN** an editor deletes a module that holds three lessons and confirms
- **THEN** the module and its three lessons are gone, and the other modules keep their order

#### Scenario: Course deleted
- **WHEN** an owner deletes a course that has modules and lessons
- **THEN** the course, its modules and its lessons are gone

### Requirement: Modules and lessons stay within their course and organization
The system SHALL address a module and a lesson by public identifier inside the address of their course, and SHALL answer "not found" for one that belongs to another course or another organization, whatever permissions the person holds. Page data SHALL hold nothing of another organization's modules or lessons.

#### Scenario: Lesson of another course
- **WHEN** an editor of course A requests or changes a lesson of course B through course A's address
- **THEN** the response is "not found" and the lesson is unchanged

#### Scenario: Another organization's lesson
- **WHEN** an owner of organization B requests, edits or deletes a lesson of organization A through organization B's address
- **THEN** the response is "not found" and the lesson is unchanged

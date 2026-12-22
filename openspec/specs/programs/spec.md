# programs Specification

## Purpose

An organization's programs: structured offerings made of one or more courses in a set order, with program outcomes and stored rules for how the program is taken and completed, who manages them, and how they stay inside their organization (CRS-03).

## Requirements

### Requirement: Program record
The system SHALL let an organization keep programs. A program SHALL have a title, a code that is unique within the organization ignoring case, a description in plain text, an ordered list of outcome statements, a status and one owner. A new program SHALL be a draft, and this capability SHALL offer no other status. The owner SHALL be an active member who may manage programs (CRS-03).

#### Scenario: Program created
- **WHEN** a training manager creates the program "Certificate in Welding" with code "CW-1" and two outcomes
- **THEN** the program is saved as a draft with the manager as its owner and the outcomes in the order given

#### Scenario: Duplicate code
- **WHEN** someone creates a program with a code another program of the organization already uses
- **THEN** the program is refused with a field error on the code

#### Scenario: Same code as a course
- **WHEN** someone creates a program whose code is also the code of a course in the organization
- **THEN** the program is saved

### Requirement: Courses in a program
A program SHALL contain one or more courses of the same organization, in a set order, each at most once. Each course SHALL be marked required or elective. A course SHALL be able to be in several programs (CRS-03).

#### Scenario: Program without courses
- **WHEN** someone saves a program with no course
- **THEN** the program is refused with a field error on the courses

#### Scenario: Order kept
- **WHEN** a manager saves a program with "Welding Basics" first and "Advanced Welding" second, then moves "Advanced Welding" to the top
- **THEN** the program page lists "Advanced Welding" first

#### Scenario: Course of another organization
- **WHEN** someone submits a course of organization A in a program of organization B
- **THEN** the save is refused and nothing changes

#### Scenario: Same course twice
- **WHEN** someone submits the same course twice in one program
- **THEN** the save is refused with a field error on the courses

### Requirement: Sequencing and completion rules are stored
A program SHALL record how it is taken: its courses in the listed order, or in any order. It SHALL record what completes it: every required course, plus a number of elective courses that SHALL NOT exceed the electives it contains. These rules are stored only: this capability does not enroll anyone or decide completion (CRS-03).

#### Scenario: Electives required
- **WHEN** a manager saves a program with two required courses, three electives and "2 electives" to complete
- **THEN** the program page shows the listed order or any order as chosen, the two required courses, and that two of the three electives are needed

#### Scenario: More electives than the program has
- **WHEN** someone asks for three electives in a program that contains two
- **THEN** the save is refused with a field error on the number of electives

### Requirement: Managing programs
A person holding "manage programs" SHALL be able to create, edit and delete any program of the organization. A person holding "view courses" SHALL see every program and its courses, and the page of a course SHALL list the programs that contain it. Anyone else SHALL be refused on every program page and SHALL be shown no link to them.

#### Scenario: Teacher views but cannot change
- **WHEN** a teacher opens a program and then sends a change to it
- **THEN** the program page is shown, and the change is refused with the program unchanged

#### Scenario: Program deleted
- **WHEN** a training manager deletes a program
- **THEN** the program is gone and its courses remain

#### Scenario: Learner refused
- **WHEN** a learner opens the program list or a program page
- **THEN** the request is refused

### Requirement: Programs stay within their organization
The system SHALL address a program by its public identifier inside its organization's address, and SHALL answer "not found" for a program that belongs to another organization, whatever permissions the person holds elsewhere. Page data SHALL hold nothing of another organization's programs.

#### Scenario: Another organization's program
- **WHEN** an owner of organization B requests, edits or deletes a program of organization A through organization B's address
- **THEN** the response is "not found" and the program is unchanged

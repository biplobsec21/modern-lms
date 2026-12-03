# academic-periods Specification

## Purpose

An organization's academic and training periods (terms, intakes, training years): their names and dates, who manages them, and how they stay within their organization (ORG-03, ORG-14).

## Requirements

### Requirement: Period fields and date rules
The system SHALL let an organization define periods, each with a name, a start date, an end date and a grade close date. Dates SHALL be calendar days in the organization's time zone. The end date SHALL NOT be before the start date, and the grade close date SHALL NOT be before the end date. Period names SHALL be unique within an organization, ignoring case and surrounding spaces. Periods MAY overlap.

#### Scenario: Period created
- **WHEN** a permitted member creates "2027 Intake 1" from 1 January 2027 to 30 June 2027 with grades closing on 15 July 2027
- **THEN** the period is listed with those dates

#### Scenario: End before start
- **WHEN** someone saves a period whose end date is before its start date
- **THEN** the period is refused with a field error on the end date

#### Scenario: Grade close before end
- **WHEN** someone saves a period whose grade close date is before its end date
- **THEN** the period is refused with a field error on the grade close date

#### Scenario: Duplicate name
- **WHEN** someone creates a period named " 2027 intake 1 " in an organization that already has "2027 Intake 1"
- **THEN** the period is refused with a field error on the name

#### Scenario: Same name in another organization
- **WHEN** two organizations each create a period named "2027 Intake 1"
- **THEN** both periods are saved

#### Scenario: Overlapping periods
- **WHEN** someone creates a period whose dates overlap another period of the organization
- **THEN** the period is saved

### Requirement: Managing periods
A person holding the "manage academic periods" permission SHALL be able to list, create, edit and delete the organization's periods. Periods SHALL be listed newest start date first. Anyone without the permission SHALL be refused, and SHALL be shown no link to the periods page. Grade-edit overrides after the grade close date and period weights are not covered by this requirement.

#### Scenario: Training manager edits a period
- **WHEN** a training manager changes a period's end date to a later day
- **THEN** the new date is saved and shown

#### Scenario: Period deleted
- **WHEN** an administrator deletes a period
- **THEN** it is no longer listed

#### Scenario: Teacher refused
- **WHEN** a teacher opens the periods page or sends a request to create, edit or delete a period
- **THEN** the request is refused and nothing changes

### Requirement: Periods stay within their organization
The system SHALL address a period by its public identifier inside its organization's address, and SHALL answer "not found" for a period that belongs to another organization, whatever permissions the person holds elsewhere.

#### Scenario: Another organization's period
- **WHEN** an administrator of organization A requests, edits or deletes a period of organization B through organization A's address
- **THEN** the request is answered "not found" and the period is unchanged

### Requirement: Period changes are audited
The system SHALL record an organization audit entry when a period is created, edited or deleted. The entry SHALL name the period, and SHALL hold the values set, the fields changed with before and after values, or the values removed, respectively (AUD-01).

#### Scenario: Period edited
- **WHEN** an administrator moves a period's grade close date from 15 July to 31 July
- **THEN** one entry records the administrator, the period and the grade close date change from 15 July to 31 July

#### Scenario: Refused change leaves no entry
- **WHEN** a period save is refused for invalid dates
- **THEN** no audit entry is recorded

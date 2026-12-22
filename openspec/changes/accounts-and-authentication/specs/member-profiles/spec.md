# Spec Delta

## Purpose

Holds what one organization records about one of its members: learner number, age, external identifiers and photo, kept apart from other organizations.

## ADDED Requirements

### Requirement: Profile per organization
The system SHALL keep a member's profile separately for each organization. A person holding "view member profiles" SHALL see it, "manage member profiles" SHALL change it, and the member SHALL see their own. No organization SHALL see another's (ACC-05, ACC-06).

#### Scenario: Two organizations
- **WHEN** organization A records a date of birth for a person who also belongs to organization B
- **THEN** organization B's profile of that person is unchanged

#### Scenario: Without permission
- **WHEN** a teacher requests another member's profile
- **THEN** access is refused

#### Scenario: Other organization
- **WHEN** an administrator of organization B requests the profile of a member of organization A only
- **THEN** the response is "not found"

#### Scenario: Member removed
- **WHEN** a member is removed from the organization
- **THEN** their profile and identifiers there are deleted

### Requirement: Learner numbers
The system SHALL let holders of "manage member profiles" give a member who is a learner a number unique within the organization, ignoring letter case, that cannot be read as a mobile number. The organization SHALL choose whether learner-number sign-in is on; it SHALL be off at first (ACC-10).

#### Scenario: Duplicate
- **WHEN** a number already used in the organization is entered
- **THEN** a field error is shown

#### Scenario: Same number elsewhere
- **WHEN** another organization already uses that number
- **THEN** it is accepted

#### Scenario: Looks like a mobile number
- **WHEN** a value that is a valid mobile number is entered as a learner number
- **THEN** it is refused

### Requirement: Age and minor status
The system SHALL hold a date of birth or an age band (under 13, 13 to 15, 16 to 17, 18 or over), and derive minor, adult or unknown from it and the organization's adult age, 18 by default. When a band cannot decide, the member SHALL count as a minor (ACC-15).

#### Scenario: Birthday
- **WHEN** a member born 18 years ago today, in the organization's time zone, is looked at
- **THEN** they are an adult, and the day before they were a minor

#### Scenario: Nothing recorded
- **WHEN** neither a date nor a band is recorded
- **THEN** the status is unknown, never adult

#### Scenario: Future date
- **WHEN** a date of birth in the future is entered
- **THEN** a field error is shown

### Requirement: External identifiers
The system SHALL hold national ID, passport (with expiry) and regulator registration numbers, validated by type, encrypted at rest and unique per type within the organization. Seeing them needs "view external identifiers" and changing them "manage external identifiers", except that members see their own (ACC-14).

#### Scenario: Stored unreadable
- **WHEN** a passport number is saved
- **THEN** the stored record does not contain it in readable form

#### Scenario: Passport without expiry
- **WHEN** a passport number is entered with no expiry date
- **THEN** a field error is shown

#### Scenario: Profile viewer without identifier permission
- **WHEN** a training manager opens a member's profile
- **THEN** no identifier value is sent to their browser

#### Scenario: Reveal is recorded
- **WHEN** an administrator reveals a member's identifier
- **THEN** an audit entry records who revealed which type for whom, without the value

#### Scenario: Support view
- **WHEN** platform staff in a support view open a member
- **THEN** no profile detail or identifier is shown

### Requirement: Profile photo
When the organization has photos switched on, the system SHALL let members set and remove their own photo there, and holders of "manage member profiles" remove it. Photos SHALL follow the file rules for scanning, private storage and authorized download (ACC-06).

#### Scenario: Switched off
- **WHEN** photos are off and someone uploads one
- **THEN** the upload is refused and no photo field is shown

#### Scenario: Not yet scanned
- **WHEN** a photo is still being checked
- **THEN** it is not shown to anyone

### Requirement: Member settings of an organization
The system SHALL let holders of "update organization" turn learner-number sign-in and member photos on or off and set the adult age between 13 and 21.

#### Scenario: Sign-in switched off again
- **WHEN** an owner turns learner-number sign-in off
- **THEN** the numbers are kept and sign-in with them stops working

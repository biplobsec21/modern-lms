# tenant-isolation Specification

## Purpose

Guarantees that every piece of organization-owned data is read, written, cached, stored, validated and processed only within its own organization, and that an automated suite proves this before any release.

## Requirements

### Requirement: Organization in the address
The system SHALL identify the organization of every organization page by a slug at the start of the path (`/{organization}/...`). On every request it SHALL check the person's active membership or, for platform staff, their active support grant for that organization (TEN-02, TEN-09, ROL-12).

#### Scenario: Member
- **WHEN** an active member opens `/{their-organization}/dashboard`
- **THEN** the dashboard of that organization is shown

#### Scenario: Not a member
- **WHEN** a signed-in person opens a page of an organization they do not belong to
- **THEN** the response is "not found", the same as for an organization that does not exist

#### Scenario: Not signed in
- **WHEN** a visitor who is not signed in opens an organization page
- **THEN** they are sent to the sign-in page

#### Scenario: Grant for another organization
- **WHEN** the holder of an active support grant for organization A opens a page of organization B
- **THEN** the response is "not found"

#### Scenario: Grant not active
- **WHEN** platform staff whose grant for organization A is pending, denied, cancelled, ended or past its end time opens a page of organization A
- **THEN** the response is "not found"

#### Scenario: Another person's grant
- **WHEN** a platform support person opens a page of organization A while only a colleague holds an active grant for it
- **THEN** the response is "not found"

#### Scenario: Grant holder without two-factor
- **WHEN** the holder of an active grant has since turned off two-factor authentication and opens a page of that organization
- **THEN** they are sent to the two-factor setup page and see no organization data

### Requirement: Organization data is reached only through its organization
The system SHALL answer "not found" when an organization page is asked for a record that belongs to another organization, even when the person is an active member of the organization in the address (TEN-05, TEN-10).

#### Scenario: Foreign record under own organization
- **WHEN** an administrator of organization B opens organization B's edit page for a user who belongs only to organization A
- **THEN** the response is "not found" and nothing about that user is returned

#### Scenario: Foreign record in a form
- **WHEN** a form in organization B submits the identifier of a branch or user that belongs to organization A
- **THEN** validation rejects it as not found and nothing is saved

### Requirement: Fail closed without an organization
The system SHALL refuse to read or write organization-owned data when no organization is selected, and SHALL never fall back to reading data from all organizations (TEN-04).

#### Scenario: No organization selected
- **WHEN** code reads organization-owned records while no organization is selected
- **THEN** the read fails with an error and returns no rows

#### Scenario: Cross-organization work
- **WHEN** a platform task needs records from several organizations
- **THEN** it does so only through a named, approved cross-organization path that is covered by the architecture tests

### Requirement: Records cannot cross organizations
The system SHALL make it impossible to store a record that belongs to one organization while pointing at another organization's record, enforced by the database as well as the application (business rule 1, TEN-06).

#### Scenario: Cross-organization reference
- **WHEN** something tries to save a record of organization B that references a record of organization A
- **THEN** the database rejects the write

#### Scenario: Wrong organization on save
- **WHEN** code tries to save an existing record of organization A while organization B is selected
- **THEN** the save is refused

### Requirement: Public identifiers
The system SHALL expose organization-owned records and user accounts in addresses and page data only by public identifiers that are not sequential, and never by internal numeric ids (TEN-11).

#### Scenario: User address
- **WHEN** an administrator opens a user's edit page
- **THEN** the address contains the user's public identifier, not a number

#### Scenario: Page data
- **WHEN** any organization page is rendered
- **THEN** its page data contains no internal numeric ids of organization-owned records or users

### Requirement: Background work keeps its organization
The system SHALL run each organization-specific background job in the organization that queued it, SHALL clear that organization when the job ends, and SHALL refuse to run a tenant job that carries no organization (TEN-07).

#### Scenario: Job runs in its organization
- **WHEN** a job queued while organization A was selected is processed by a worker with no organization selected
- **THEN** it reads only organization A's data

#### Scenario: Context cleared
- **WHEN** a worker processes a job for organization A followed by a job for organization B
- **THEN** the second job sees only organization B's data

#### Scenario: Job without an organization
- **WHEN** an organization-specific job is processed without an organization in its payload
- **THEN** it fails without touching any data

### Requirement: Cached, stored and rate-limited data is separated by organization
The system SHALL prefix every cache key, lock key and rate-limit key for organization data, and every stored file path, with the organization, and SHALL generate stored file names rather than use names supplied by people (TEN-08).

#### Scenario: Same cache name in two organizations
- **WHEN** organizations A and B both cache a value under the same name
- **THEN** each reads back only its own value

#### Scenario: File path
- **WHEN** a file is stored for organization A
- **THEN** its path starts with organization A's prefix and its name is generated

### Requirement: Session holds only the current organization
The system SHALL keep only the current organization's identifier in the session, and SHALL re-check membership instead of trusting it (TEN-09).

#### Scenario: Session from an earlier membership
- **WHEN** a person's session names an organization whose membership was later suspended
- **THEN** shared page data shows no information from that organization

### Requirement: Isolation suite is a release gate
The system SHALL include an automated isolation suite that runs as its own continuous-integration step, and any failure SHALL fail the build (TEN-10, TST-04).

#### Scenario: Route without a fixture
- **WHEN** a developer adds an organization route whose parameters the suite cannot fill with another organization's records
- **THEN** the suite fails and names the route

#### Scenario: Table without an organization
- **WHEN** a migration adds a table without an organization column that is not on the list of global tables
- **THEN** the suite fails and names the table

#### Scenario: Leaking page
- **WHEN** any organization page returns another organization's identifiers or names in its page data
- **THEN** the suite fails

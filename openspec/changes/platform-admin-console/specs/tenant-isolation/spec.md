# Spec Delta

## MODIFIED Requirements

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

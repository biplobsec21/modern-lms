# Spec Delta

## MODIFIED Requirements

### Requirement: Users are managed only within the administrator's organization
The system SHALL restrict listing, creating and changing users to the administrator's own organization, SHALL address users by their public identifier, and SHALL answer "not found" for any user or organization outside it.

#### Scenario: Other organization
- **WHEN** an administrator requests a user or user list belonging to another organization
- **THEN** the request is refused and no data from that organization is returned

#### Scenario: Not found, not forbidden
- **WHEN** an administrator of organization B opens the edit page of a user who belongs only to organization A, or opens organization A's user list
- **THEN** the response is "not found"

#### Scenario: User in both organizations
- **WHEN** an administrator of organization B edits a user who belongs to organizations A and B
- **THEN** only the user's role and details in organization B are shown and changed

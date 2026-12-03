# Spec Delta

## MODIFIED Requirements

### Requirement: Authorization order
Every authorization decision on page data, actions, downloads and background work SHALL check, in order:

1. the person's active membership in the organization that owns the record or, failing that, their active support grant for that organization;
2. the permission in that organization: through the person's roles for a member, or through the fixed read-only support set for a grant holder.

The decision SHALL deny when either check cannot be evaluated, for example a record with no organization or an unknown permission. Hiding a control SHALL NOT replace this check (ROL-08, ROL-12, PRV-16).

#### Scenario: Suspended membership with a role
- **WHEN** a person whose membership is suspended still holds the administrator role
- **THEN** every request to that organization answers "not found"

#### Scenario: Record from another organization
- **WHEN** an administrator of organization B requests an action on a user who belongs only to organization A
- **THEN** the request answers "not found"

#### Scenario: Unknown permission
- **WHEN** code asks whether a person holds a permission key that is not in the catalogue
- **THEN** the answer is "no" and the attempt is reported as an error

#### Scenario: Grant holder asks for a write permission
- **WHEN** code asks whether the holder of an active support grant holds "update organization"
- **THEN** the answer is "no"

#### Scenario: Grant in another organization
- **WHEN** code asks whether the holder of an active support grant for organization A may view users in organization B
- **THEN** the answer is "no"

# Spec Delta

## MODIFIED Requirements

### Requirement: Membership status
The system SHALL record each person's membership of an organization with a status of active or suspended. What the person may do SHALL come from their role assignments, not from the membership. A suspended membership SHALL count as no membership for access, whatever role assignments it has (business rule 2).

#### Scenario: Suspended member
- **WHEN** a person whose membership is suspended opens any page of that organization
- **THEN** the page answers "not found"

#### Scenario: Suspension takes effect at once
- **WHEN** a membership is suspended while the person is signed in
- **THEN** their very next request to that organization answers "not found"

#### Scenario: Member with no current assignment
- **WHEN** an active member whose assignments have all ended opens the organization
- **THEN** they can reach their dashboard and account pages, and are refused every page that needs a permission

### Requirement: Organization settings page
The system SHALL provide an organization settings page inside the organization's address. Each part of it SHALL be shown and accepted only for people holding its permission:

- renaming the organization needs "update organization";
- managing members needs "manage members";
- invitations need "create invitations" or "cancel invitations".

#### Scenario: Administrator renames
- **WHEN** an administrator changes the organization name on the settings page
- **THEN** the new name is shown everywhere and the slug is unchanged

#### Scenario: Member without permission
- **WHEN** a member without the update permission submits a new name
- **THEN** the request is refused and the name is unchanged

#### Scenario: Removing the last owner
- **WHEN** someone removes from the organization the only person holding a current owner assignment
- **THEN** the removal is refused with a message that the organization needs an owner

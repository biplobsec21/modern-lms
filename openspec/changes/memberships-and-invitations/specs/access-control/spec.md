# Spec Delta

## MODIFIED Requirements

### Requirement: Organization always has an owner
Every organization SHALL keep at least one active member holding the owner role. The following SHALL be refused:

- revoking the owner role from the last active holder;
- removing the last active holder from the organization;
- suspending the last active holder.

The owner role SHALL be granted only by a person who holds it.

#### Scenario: Last owner
- **WHEN** an owner revokes the owner role from the only owner of the organization
- **THEN** the request is refused with a message that the organization needs an owner

#### Scenario: Owner role granted by an administrator
- **WHEN** an administrator who is not an owner grants someone the owner role
- **THEN** the grant is refused

#### Scenario: Suspending the last active owner
- **WHEN** one of two owners suspends the other, and the remaining owner then tries to suspend themselves
- **THEN** the first suspension succeeds and the second is refused with a message that the organization needs an owner

#### Scenario: Suspended owner does not count
- **WHEN** an organization has two owners, one of them suspended, and the active owner revokes their own owner role
- **THEN** the request is refused with a message that the organization needs an owner

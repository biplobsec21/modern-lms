# Spec Delta

## ADDED Requirements

### Requirement: Feature flag changes are audited
The system SHALL record an audit entry for every change to a feature flag, naming the flag and holding its state before and after (ORG-11, AUD-06). A change to a platform default or lock SHALL be recorded in the platform audit history, with the platform administrator as actor. An organization's choice SHALL be recorded in that organization's history. A request that changes nothing, and a refused request, SHALL leave no entry.

#### Scenario: Organization switches a module on
- **WHEN** an owner switches "direct-messaging" on in their organization
- **THEN** one entry in that organization's history records the owner as actor, the flag as subject and the state change from off to on

#### Scenario: Platform locks a flag
- **WHEN** a platform administrator sets "ai-features" to off and locked
- **THEN** one platform entry records the administrator as actor, the flag, and the default and lock before and after, and no organization's history shows it

#### Scenario: Same state again
- **WHEN** an owner submits the state their organization has already chosen for a flag
- **THEN** nothing changes and no entry is recorded

#### Scenario: Refused change
- **WHEN** an organization's change to a locked flag is refused
- **THEN** no entry is recorded

# Spec Delta

## MODIFIED Requirements

### Requirement: Demo users for every user type
When demo mode is on, the system SHALL provide a seeding command that creates:

- two demo organizations;
- one verified demo user for each user type that signs in, with a fixed documented mobile number and the shared demo password.

Each demo user SHALL hold the system role template of its user type. The platform administrator is the exception: it holds the administrator template until platform administration has its own authority. One demo user SHALL belong to both organizations with a different role in each.

#### Scenario: Seeding creates the personas
- **WHEN** the demo seeder runs with demo mode on
- **THEN** these accounts exist, each a member of the demo organization holding the matching template:
  - platform administrator;
  - organization owner;
  - organization administrator;
  - training manager;
  - teacher;
  - assessor (assistant/assessor template);
  - learner;
  - guardian.

#### Scenario: Second organization
- **WHEN** the demo seeder runs with demo mode on
- **THEN** a second demo organization exists, and the documented demo user who belongs to both organizations is a training manager in one and a teacher in the other

#### Scenario: Seeding twice
- **WHEN** the demo seeder runs a second time
- **THEN** no duplicate users, organizations or role grants are created, and passwords are reset to the shared demo password

#### Scenario: Demo user signs in
- **WHEN** a person signs in with a demo mobile number and the shared demo password
- **THEN** they reach the dashboard without a verification step

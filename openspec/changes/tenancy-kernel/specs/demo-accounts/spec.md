# Spec Delta

## MODIFIED Requirements

### Requirement: Demo users for every user type
When demo mode is on, the system SHALL provide a seeding command that creates two demo organizations and one verified demo user for each user type that signs in, each with a fixed documented mobile number and the shared demo password; one demo user SHALL belong to both organizations with different roles.

#### Scenario: Seeding creates the personas
- **WHEN** the demo seeder runs with demo mode on
- **THEN** a platform administrator, organization owner, organization administrator, training manager, teacher, assessor, learner and guardian account exist, each belonging to the demo organization with a role

#### Scenario: Second organization
- **WHEN** the demo seeder runs with demo mode on
- **THEN** a second demo organization exists, and the documented demo user who belongs to both organizations has a different role in each

#### Scenario: Seeding twice
- **WHEN** the demo seeder runs a second time
- **THEN** no duplicate users or organizations are created and passwords are reset to the shared demo password

#### Scenario: Demo user signs in
- **WHEN** a person signs in with a demo mobile number and the shared demo password
- **THEN** they reach the dashboard without a verification step

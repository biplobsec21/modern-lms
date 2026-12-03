# demo-accounts Specification

## Purpose

Gives developers and demonstrators ready-made accounts and a predictable passcode in non-production environments, while guaranteeing that none of it can work in production.

## Requirements

### Requirement: Demo mode is configured by environment
The system SHALL read demo mode, the shared demo password and the demo passcode from environment configuration, and SHALL treat demo mode as off when the switch is absent.

#### Scenario: Demo mode off by default
- **WHEN** the environment has no demo mode switch
- **THEN** no demo passcode is accepted and the demo seeder creates nothing

### Requirement: Demo users for every user type
When demo mode is on, the system SHALL provide a seeding command that creates two demo organizations and one verified demo user for each user type that signs in, with a fixed documented mobile number and the shared demo password.

Each organization demo user SHALL hold its user type's system role template. The demo platform administrator SHALL hold the platform administrator role and no organization membership. One demo user SHALL belong to both organizations with a different role in each.

#### Scenario: Seeding creates the personas
- **WHEN** the demo seeder runs with demo mode on
- **THEN** these accounts exist, each a member of the demo organization holding the matching template:
  - organization owner;
  - organization administrator;
  - training manager;
  - teacher;
  - assessor (assistant/assessor template);
  - learner;
  - guardian.

#### Scenario: Demo platform administrator
- **WHEN** the demo seeder runs with demo mode on
- **THEN** the demo platform administrator exists with the platform administrator role and is not a member of either demo organization, including after a seeder run that finds an old membership

#### Scenario: Second organization
- **WHEN** the demo seeder runs with demo mode on
- **THEN** a second demo organization exists, and the documented demo user who belongs to both organizations is a training manager in one and a teacher in the other

#### Scenario: Seeding twice
- **WHEN** the demo seeder runs a second time
- **THEN** no duplicate users, organizations or role grants are created, and passwords are reset to the shared demo password

#### Scenario: Demo user signs in
- **WHEN** a person signs in with a demo organization user's mobile number and the shared demo password
- **THEN** they reach the dashboard without a verification step

#### Scenario: Demo platform administrator signs in
- **WHEN** a person signs in as the demo platform administrator for the first time
- **THEN** they are asked to set up two-factor authentication before the console opens, as for any platform staff

### Requirement: Demo passcode
When demo mode is on in a non-production environment, the system SHALL accept the configured demo passcode wherever a one-time passcode is requested.

#### Scenario: Demo passcode accepted
- **WHEN** demo mode is on in a local environment and the demo passcode is entered on the verification step
- **THEN** verification succeeds

#### Scenario: Real passcode still works
- **WHEN** demo mode is on and the actual issued passcode is entered
- **THEN** verification succeeds

### Requirement: Demo mode cannot run in production
The system SHALL refuse to start when the environment is production and any demo setting is present, and SHALL never accept the demo passcode in production.

#### Scenario: Misconfigured production
- **WHEN** the application boots in production with demo mode or a demo passcode set
- **THEN** it fails with a clear configuration error and serves no requests

#### Scenario: Demo numbers are never messaged
- **WHEN** a passcode is issued for a demo mobile number
- **THEN** no message is handed to an external provider

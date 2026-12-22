# Spec Delta

## Purpose

The settings a person controls for their own account: how they are addressed, their language and time zone, which notices reach them, and their recent activity.

## ADDED Requirements

### Requirement: Personal preferences
The system SHALL let a person set an optional preferred display name, interface language (from those the platform ships) and IANA time zone, and clear each to return to the default (ACC-06).

#### Scenario: Display name
- **WHEN** a person sets a preferred display name
- **THEN** the interface addresses them by it, while user administration, exports and audit entries keep the full name

#### Scenario: Cleared
- **WHEN** a person clears their language
- **THEN** pages follow the organization's language again

#### Scenario: Invalid value
- **WHEN** someone submits a language the platform does not ship or an unknown time zone
- **THEN** a field error is shown and nothing changes

#### Scenario: Another account
- **WHEN** a preference update names another account
- **THEN** only the signed-in person's preferences can change

### Requirement: Notification preferences
The system SHALL let a person choose which optional notices they receive. Passcodes, security notices and support access requests SHALL be shown as essential and SHALL NOT be switched off. Today the optional notice is the email copy of an invitation (ACC-01).

#### Scenario: Invitation email off
- **WHEN** a person with an email address turns off invitation email and is then invited
- **THEN** the SMS and in-app notice arrive and no email is sent

#### Scenario: Essential notice
- **WHEN** a request tries to turn off security notices
- **THEN** it is refused

### Requirement: Recent activity
The system SHALL show a person their own recent sign-ins and security changes for the last 90 days in plain language, separately from the organization audit log. It SHALL show no other person's actions (ACC-08).

#### Scenario: Failed attempt
- **WHEN** someone entered a wrong password for the account yesterday
- **THEN** the list shows a failed sign-in with its time and address

#### Scenario: Organization actions
- **WHEN** an administrator opens the list
- **THEN** actions they took on other members are not shown there

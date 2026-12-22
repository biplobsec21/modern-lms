# Spec Delta

## ADDED Requirements

### Requirement: Account directory
The console SHALL let a platform administrator find an account by its exact mobile number and see its name, mobile number, email, status and platform role, and the names and status of its organizations, noting where it is the last active owner. It SHALL show nothing from inside an organization.

#### Scenario: Found
- **WHEN** an administrator searches a registered number
- **THEN** the account summary is shown and the lookup is recorded

#### Scenario: Platform support
- **WHEN** a platform support person opens the account directory
- **THEN** access is refused

#### Scenario: No browsing
- **WHEN** an administrator opens the directory without a number
- **THEN** no accounts are listed

### Requirement: Account actions
From an account, a platform administrator SHALL be able to suspend or reactivate it, reset its second factors, and set a temporary password, each with a reason and a recently confirmed password, never on their own account. Each SHALL be recorded in the platform history.

#### Scenario: Temporary password for a shared account
- **WHEN** an administrator sets a temporary password for a person who belongs to two organizations
- **THEN** their sessions end, they are told by message and they must choose a password at next sign-in

#### Scenario: Password not recently confirmed
- **WHEN** an action is submitted without a recent password confirmation
- **THEN** the administrator is asked to confirm it first

## MODIFIED Requirements

### Requirement: Platform staff must use two-factor authentication
The system SHALL let a person with a platform role use console pages and support views only with a second factor, proved in the current session. A passkey or an authenticator code counts. Without one, every console page SHALL send them to set it up or to prove it, with a message saying why (ACC-02, SEC-03).

#### Scenario: Without two-factor
- **WHEN** a platform administrator with no second factor opens the console
- **THEN** they are sent to the setup page and see no console data

#### Scenario: Two-factor turned off
- **WHEN** a platform administrator removes their only second factor and then opens the console
- **THEN** they are sent to the setup page

#### Scenario: With two-factor
- **WHEN** a platform administrator who has proved their factor in this session opens the console
- **THEN** the console is shown

#### Scenario: Not proved in this session
- **WHEN** a platform administrator with a passkey signed in with only their password opens the console
- **THEN** they are asked for the passkey first

### Requirement: Platform staff land on the console
The system SHALL send a person with a platform role who signs in and has no active organization to the console, instead of the page explaining they have no organization.

#### Scenario: Platform administrator signs in
- **WHEN** a platform administrator who belongs to no organization signs in
- **THEN** they land on the console, after setting up or proving a second factor if they have not done so in this session

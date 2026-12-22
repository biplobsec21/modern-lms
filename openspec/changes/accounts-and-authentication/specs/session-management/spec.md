# Spec Delta

## Purpose

Lets people see where they are signed in and end those sessions, and ends sessions when an account's security changes.

## ADDED Requirements

### Requirement: Session list
The system SHALL show a signed-in person their own active sessions with the device and browser, IP address and last activity, marking the current one, and SHALL NOT expose session identifiers (ACC-11).

#### Scenario: Two devices
- **WHEN** a person signed in on a phone and a laptop opens the list on the laptop
- **THEN** both are listed and the laptop is marked as this device

#### Scenario: Only their own
- **WHEN** a person opens the list
- **THEN** no other account's session is shown

### Requirement: Revoking sessions
The system SHALL let a person end one of their other sessions, or all of them, after confirming their password. An ended session SHALL be refused on its next request, and remembered sign-ins on other devices SHALL stop working.

#### Scenario: Revoke one
- **WHEN** a person revokes the phone's session
- **THEN** the phone's next request is sent to the sign-in page and the laptop stays signed in

#### Scenario: Revoke all others
- **WHEN** a person chooses "sign out everywhere else"
- **THEN** only the current session remains

#### Scenario: Someone else's session
- **WHEN** a request names a session that belongs to another account
- **THEN** the response is "not found" and that session continues

### Requirement: Security changes end other sessions
The system SHALL end every other session and remembered sign-in of an account when its password, mobile number or second factors change. Suspension, deletion and factor reset SHALL end all of them (ACC-11, SEC-05).

#### Scenario: Password changed
- **WHEN** a person changes their password on one device
- **THEN** that device stays signed in and every other session ends

#### Scenario: Passkey removed
- **WHEN** a person removes a passkey
- **THEN** their other sessions end

#### Scenario: Membership suspended
- **WHEN** a member of two organizations is suspended in one
- **THEN** that organization refuses their next request and they stay signed in for the other

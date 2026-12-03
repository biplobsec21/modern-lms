# otp-verification Specification

## Purpose

Issues and checks one-time passcodes sent to a mobile number, so the system can confirm that a person controls that number.

## Requirements

### Requirement: Passcode issue and delivery
The system SHALL issue a numeric one-time passcode bound to one mobile number and one purpose, deliver it through the configured message channel, and keep only a non-reversible form of the code.

#### Scenario: Code is sent
- **WHEN** a passcode is requested for a password reset
- **THEN** a message containing the code is handed to the configured channel and the stored record does not contain the code in readable form

#### Scenario: Development channel
- **WHEN** the message channel is set to the log channel in a non-production environment
- **THEN** the code is written to the application log and no external message is sent

### Requirement: Passcode verification
The system SHALL accept a passcode only once, only before it expires, and only for the mobile number and purpose it was issued for.

#### Scenario: Correct code
- **WHEN** the correct code is submitted before expiry
- **THEN** verification succeeds and the code is consumed

#### Scenario: Expired code
- **WHEN** the correct code is submitted after expiry
- **THEN** verification fails and the user is offered a new code

#### Scenario: Reuse
- **WHEN** a code that already succeeded is submitted again
- **THEN** verification fails

#### Scenario: Wrong purpose
- **WHEN** a code issued for a mobile number change is submitted to the password reset step
- **THEN** verification fails

### Requirement: Abuse limits
The system SHALL limit wrong attempts per passcode, enforce a waiting time before a resend, and limit passcode requests per mobile number and per address.

#### Scenario: Too many wrong attempts
- **WHEN** wrong codes are submitted more times than the configured limit for one passcode
- **THEN** that passcode is invalidated and a new one must be requested

#### Scenario: Resend too soon
- **WHEN** a resend is requested before the waiting time has passed
- **THEN** no new code is issued and the user is shown how long to wait

#### Scenario: Request flood
- **WHEN** passcode requests for one mobile number exceed the configured limit in the time window
- **THEN** further requests are refused until the window passes

### Requirement: Passcodes stay out of records
The system SHALL NOT write passcodes to audit entries, error reports or logs, except through the development log channel.

#### Scenario: Failure report
- **WHEN** message delivery fails and the failure is recorded
- **THEN** the record identifies the attempt without containing the code

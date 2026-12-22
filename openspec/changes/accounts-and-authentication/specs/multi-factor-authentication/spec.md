# Spec Delta

## Purpose

Decides who must prove a second factor, which factors count, when it is asked for and how a lost factor is recovered.

## ADDED Requirements

### Requirement: Roles that require a second factor
The system SHALL require a second factor of: every platform staff member; and, in an organization, a member who holds the owner or administrator role, a permission to export, assign or manage roles, recover another account, view as another member or see external identifiers, or a role that organization has marked (ACC-02).

#### Scenario: Owner without a factor
- **WHEN** an owner who has no second factor opens a page of their organization
- **THEN** they are sent to set one up, with a message saying why, and see no organization data

#### Scenario: Custom role with export
- **WHEN** a member holds only a custom role that includes "export audit history" and has no second factor
- **THEN** they are sent to set one up before the organization opens

#### Scenario: Teacher
- **WHEN** a teacher with no second factor opens an organization that has marked no extra role
- **THEN** the page is shown

#### Scenario: Role granted while signed in
- **WHEN** a signed-in teacher without a factor is granted the administrator role
- **THEN** their next request to that organization sends them to set one up

### Requirement: Organizations may require more roles
The system SHALL let a person holding "update organization" mark further roles as requiring a second factor, and unmark them. They SHALL NOT be able to lift the requirement from the roles the platform requires.

#### Scenario: Teachers marked
- **WHEN** an administrator marks the teacher role
- **THEN** a teacher without a factor is sent to set one up on their next request

#### Scenario: Built-in requirement stays
- **WHEN** a request tries to unmark the owner role
- **THEN** it is refused and owners still need a second factor

### Requirement: Accepted factors
A second factor SHALL be a passkey with user verification or a time-based one-time code from an authenticator app. A passcode sent by SMS or email SHALL NOT count. Every user SHALL be able to set up either, and several passkeys (SEC-03, SSO-07).

#### Scenario: Passkey only
- **WHEN** an owner has a registered passkey and no authenticator code, and proves the passkey
- **THEN** their organization opens

#### Scenario: Mobile passcode
- **WHEN** an owner has verified their mobile number but has no passkey or authenticator code
- **THEN** they are still treated as having no second factor

### Requirement: The session must have used the factor
The system SHALL open a protected page only in a session where the person proved a second factor, at sign-in, at enrolment or when asked. Having one set up is not enough. The check SHALL apply when switching into an organization that requires it (ACC-12).

#### Scenario: Remembered sign-in
- **WHEN** an owner returns through "remember me" without proving a factor and opens their organization
- **THEN** they are asked for the factor, and after proving it land on the page they asked for

#### Scenario: Switching organizations
- **WHEN** a person who signed in with a password only, has a passkey, teaches in organization A and owns organization B switches from A to B
- **THEN** they are asked for the passkey before any data of B is shown

#### Scenario: Passkey sign-in
- **WHEN** a person signs in with a passkey
- **THEN** no further second factor is asked in that session

#### Scenario: Submitted form
- **WHEN** a request that would change data arrives in a session that has not proved the factor
- **THEN** nothing changes and the person is asked for the factor

#### Scenario: Wrong codes
- **WHEN** wrong codes are entered repeatedly at the prompt
- **THEN** further attempts are refused for a cooling-off period

### Requirement: Factor and credential changes need the factor
When an account already has a second factor, the system SHALL require it to have been proved in the session before factors, recovery codes, the password or the mobile number are changed, in addition to password confirmation (SEC-05).

#### Scenario: Password alone cannot add a factor
- **WHEN** someone who signed in with only the password of an account that has a passkey tries to add an authenticator
- **THEN** they are asked for the passkey first and nothing is added without it

### Requirement: Factor changes are announced
The system SHALL send the person a message at their mobile number when a second factor is added, removed or reset on their account.

#### Scenario: Passkey added
- **WHEN** a passkey is registered
- **THEN** one message telling the account holder is handed to the message channel

### Requirement: Recovery codes
The system SHALL issue single-use recovery codes when the first second factor is set up, show them once, store them only in non-reversible form, and let the person replace them (SEC-03).

#### Scenario: Passkey-only account
- **WHEN** a person sets up a passkey as their first factor
- **THEN** recovery codes are shown once

#### Scenario: Code used
- **WHEN** a recovery code is accepted
- **THEN** that code cannot be used again

#### Scenario: Codes not readable later
- **WHEN** the person opens the security page afterwards
- **THEN** it shows how many codes remain and offers new ones, and shows no code

#### Scenario: Replaced
- **WHEN** the person generates new codes
- **THEN** none of the old codes work

### Requirement: Reset of a lost factor
Only a platform administrator, from the console with a reason and a recently confirmed password, or an operator, by command, SHALL remove another account's second factors. A reset SHALL remove all factors and recovery codes, end the account's sessions, tell the holder and be audited (SEC-03).

#### Scenario: Platform reset
- **WHEN** a platform administrator resets the factors of an owner who lost their phone
- **THEN** the owner is signed out everywhere, can sign in with their password, and is asked to set up a factor before their organization opens

#### Scenario: Organization administrator
- **WHEN** an organization administrator tries to remove a member's second factor
- **THEN** there is no such action and the request is refused

#### Scenario: Own account
- **WHEN** a platform administrator tries to reset their own factors from the console
- **THEN** the request is refused

#### Scenario: Reason missing
- **WHEN** a reset is submitted without a reason
- **THEN** a field error is shown and nothing is removed

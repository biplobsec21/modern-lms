# mobile-auth Specification

## Purpose

Lets people sign in and recover access using a mobile number and password, without needing an email address or public registration.

## Requirements

### Requirement: Mobile number is the account identifier
The system SHALL require a unique mobile number for every account, SHALL store it in one canonical international format, and SHALL treat an email address as optional.

#### Scenario: Local and international forms are the same account
- **WHEN** an account exists for `+8801712345678` and an administrator creates a user with `01712345678`
- **THEN** creation is rejected because the mobile number is already in use

#### Scenario: Account without email
- **WHEN** an account is created with a name, mobile number and password and no email
- **THEN** the account is created and can sign in

#### Scenario: Invalid number
- **WHEN** a value that is not a valid mobile number for the configured region is submitted
- **THEN** the form shows a field error on the mobile number and no account is created

### Requirement: Sign in with mobile number and password
The system SHALL authenticate a user with their mobile number, in local or international form, and their password.

#### Scenario: Successful sign in
- **WHEN** a registered user submits their mobile number in local form and the correct password
- **THEN** they are signed in and taken to their dashboard

#### Scenario: Wrong credentials
- **WHEN** the mobile number is unknown or the password is wrong
- **THEN** sign in fails with one generic message that does not reveal which part was wrong

#### Scenario: Repeated failures are limited
- **WHEN** sign in fails repeatedly for the same mobile number and address beyond the configured limit
- **THEN** further attempts are refused for a cooling-off period and the user is told to wait

#### Scenario: Email is not a login identifier
- **WHEN** a user submits their email address and password on the sign-in form
- **THEN** sign in fails

### Requirement: No public self-registration
The system SHALL NOT offer account registration to the public; accounts exist only when an administrator creates them.

#### Scenario: No registration page
- **WHEN** a visitor requests the registration page or submits a registration request
- **THEN** the request is not found and no account is created

#### Scenario: No sign-up link
- **WHEN** a visitor opens the sign-in page
- **THEN** it shows no link or button for creating an account

### Requirement: First sign-in password change
The system SHALL require a user whose password was set by an administrator to choose a new password before reaching any other application page.

#### Scenario: Forced change
- **WHEN** a user signs in for the first time with the temporary password
- **THEN** they are sent to a set-password page and cannot open other pages until they set a new password

#### Scenario: Temporary password cannot be kept
- **WHEN** the user submits the temporary password as their new password
- **THEN** it is rejected

### Requirement: Password reset by mobile
The system SHALL let a user set a new password after proving control of their mobile number with a one-time passcode, and SHALL NOT disclose whether a mobile number is registered.

#### Scenario: Successful reset
- **WHEN** a registered user requests a reset, enters the correct passcode and a valid new password
- **THEN** the password is changed, the passcode cannot be reused, and they can sign in with the new password

#### Scenario: Unknown number
- **WHEN** a reset is requested for a mobile number with no account
- **THEN** the response is the same as for a registered number and no passcode is sent

### Requirement: Changing the mobile number
The system SHALL require password confirmation and verification of the new number before a user's mobile number changes.

#### Scenario: New number is verified first
- **WHEN** a user submits a new mobile number in their profile and enters the passcode sent to it
- **THEN** the account's mobile number is replaced and the old number can no longer sign in

#### Scenario: Unverified change is not applied
- **WHEN** a user submits a new mobile number but does not complete verification
- **THEN** the account keeps the old mobile number

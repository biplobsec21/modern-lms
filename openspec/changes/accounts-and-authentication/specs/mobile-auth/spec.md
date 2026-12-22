# Spec Delta

## ADDED Requirements

### Requirement: Mobile verification at sign-in
The system SHALL require a signed-in person whose mobile number is not verified to enter a passcode sent to it before reaching any other page. It SHALL also require a passcode, once per session, before a temporary password set by an organization administrator is replaced, even when the number is verified, because that administrator knows the password. Both SHALL come before the first-sign-in password change (ACC-01, ACC-03).

#### Scenario: New account
- **WHEN** a user created by an administrator signs in with the temporary password
- **THEN** a passcode is sent, and after entering it they are asked to set a new password

#### Scenario: Existing unverified account
- **WHEN** an account that was never verified signs in again
- **THEN** it must verify before anything else

#### Scenario: Skipping
- **WHEN** an unverified person requests another page
- **THEN** they are sent back to verification, with sign-out available

#### Scenario: Wrong number
- **WHEN** the passcode cannot arrive because the number is wrong and an administrator corrects it
- **THEN** the next passcode goes to the corrected number

#### Scenario: Temporary password on a verified account
- **WHEN** a verified user signs in with a temporary password set by their organization's administrator
- **THEN** a passcode is sent to their number, and a new password cannot be set until it is entered

#### Scenario: Invited elsewhere after a reset
- **WHEN** an account is invited to another organization after an administrator reset its password, and that administrator signs in with the temporary password
- **THEN** without the passcode they can reach only verification and sign-out, so they cannot set a password or accept the invitation

#### Scenario: Temporary password from platform support
- **WHEN** a verified user signs in with a temporary password set by platform support
- **THEN** no passcode is asked for and they set a new password

### Requirement: Organization sign-in with a learner number
Each organization SHALL have a sign-in page in its own address accepting a mobile number or, where the organization has switched it on, a learner number, with the password. A learner number SHALL work only for an active membership of that organization (ACC-10).

#### Scenario: Learner number
- **WHEN** a learner enters their number and password on their organization's page
- **THEN** they are signed in to that organization

#### Scenario: Same number in another organization
- **WHEN** two organizations have given the same number to different people
- **THEN** each page signs in only its own learner

#### Scenario: Switched off or unknown
- **WHEN** the number is used where sign-in by number is off, or on an organization address that does not exist
- **THEN** sign-in fails with the same message as a wrong password

#### Scenario: Repeated failures
- **WHEN** wrong passwords are entered repeatedly for one learner number
- **THEN** further attempts are refused for a cooling-off period

#### Scenario: Recovery
- **WHEN** a learner who signs in by number forgets their password
- **THEN** they reset it by passcode to their mobile, or an administrator sets a temporary one, and the reset is audited

## MODIFIED Requirements

### Requirement: Mobile number is the account identifier
The system SHALL require a unique mobile number for every account that can sign in, SHALL store it in one canonical international format, and SHALL treat an email address as optional. Only an anonymized account has no mobile number.

#### Scenario: Local and international forms are the same account
- **WHEN** an account exists for `+8801712345678` and an administrator creates a user with `01712345678`
- **THEN** creation is rejected because the mobile number is already in use

#### Scenario: Account without email
- **WHEN** an account is created with a name, mobile number and password and no email
- **THEN** the account is created and can sign in

#### Scenario: Invalid number
- **WHEN** a value that is not a valid mobile number for the configured region is submitted
- **THEN** the form shows a field error on the mobile number and no account is created

#### Scenario: Anonymized account
- **WHEN** an account has been anonymized
- **THEN** it holds no mobile number and no one can sign in to it

### Requirement: First sign-in password change
The system SHALL require a user whose password was set by an administrator to choose a new password before reaching any other application page, after any passcode owed above has been entered.

#### Scenario: Forced change
- **WHEN** a user with a temporary password has signed in and entered any passcode owed
- **THEN** they are sent to a set-password page and cannot open other pages until they set a new password

#### Scenario: Temporary password cannot be kept
- **WHEN** the user submits the temporary password as their new password
- **THEN** it is rejected

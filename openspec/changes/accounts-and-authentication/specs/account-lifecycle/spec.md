# Spec Delta

## Purpose

Covers what happens to a whole account: suspension by the platform, the holder's download of their data, and deletion by anonymization.

## ADDED Requirements

### Requirement: Account suspension
A platform administrator SHALL be able to suspend an account with a reason, and reactivate it. A suspended account SHALL NOT sign in by any method or receive passcodes, and its sessions SHALL end. Its memberships, roles and records SHALL be kept (ACC-07).

#### Scenario: Suspended account signs in
- **WHEN** a suspended person enters the right password
- **THEN** they are not signed in and are told the account is suspended

#### Scenario: Wrong password
- **WHEN** someone enters a wrong password for a suspended account
- **THEN** the message is the same as for any wrong password

#### Scenario: Passkey and reset
- **WHEN** a suspended person tries a passkey or asks for a password reset
- **THEN** the passkey is refused, and the reset answers as for an unknown number and sends nothing

#### Scenario: Reactivated
- **WHEN** the account is reactivated
- **THEN** the person signs in and finds the same memberships and roles

#### Scenario: Not allowed
- **WHEN** a platform administrator tries to suspend themselves, or anyone who is not a platform administrator tries to suspend an account
- **THEN** the request is refused

### Requirement: Download of own data
The system SHALL let a signed-in person download their account data as a machine-readable file after confirming their password: account details, preferences, memberships and roles, their member profiles and identifiers, and recent activity. It SHALL contain no secrets and no other person's data (ACC-09).

#### Scenario: Member of two organizations
- **WHEN** a person who belongs to two organizations downloads their data
- **THEN** the file holds their own entries for both, and nothing about other members

#### Scenario: Secrets left out
- **WHEN** the file is produced
- **THEN** it holds no password, passcode, factor secret, recovery code or passkey key

#### Scenario: Recorded
- **WHEN** the download succeeds
- **THEN** an account entry records it

### Requirement: Deletion requests
The system SHALL let a person request deletion of their account after confirming their password, and cancel the request while it is undecided. Nobody SHALL be able to delete an account immediately themselves (ACC-09).

#### Scenario: Request
- **WHEN** a person requests deletion
- **THEN** their account keeps working and the page shows the request as waiting

#### Scenario: One at a time
- **WHEN** a person with a waiting request asks again
- **THEN** no second request is made

#### Scenario: Cancelled
- **WHEN** the person cancels before a decision
- **THEN** the request cannot be approved

#### Scenario: Direct delete
- **WHEN** a request tries to delete the signed-in account outright
- **THEN** nothing is deleted

### Requirement: Deletion review
A platform administrator SHALL approve or refuse a deletion request, giving a reason when refusing, and the person SHALL be told. Approval SHALL be refused while the person is the last active owner of any organization or holds a platform role.

#### Scenario: Last owner
- **WHEN** an administrator approves the request of an organization's only active owner
- **THEN** approval is refused, naming the organization, and nothing changes

#### Scenario: Refused
- **WHEN** an administrator refuses a request with a reason
- **THEN** the account is unchanged and the person sees the refusal and its reason

### Requirement: Approved deletion anonymizes
Approval SHALL remove the account's name, email, mobile number, credentials, preferences, member profiles, identifiers and photos, and pending invitations, end its sessions and leave it unable to sign in. Organization records and audit entries SHALL be kept, and each affected organization's history SHALL record the removal.

#### Scenario: Records remain
- **WHEN** an account that uploaded a file and created users is anonymized
- **THEN** those records remain, shown as made by a deleted account

#### Scenario: Number reused
- **WHEN** an administrator later creates a user with the freed mobile number
- **THEN** a new, unrelated account is created

#### Scenario: Audit kept
- **WHEN** the account has earlier audit entries
- **THEN** they are unchanged and verification of the history still passes

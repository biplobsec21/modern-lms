# Spec Delta

## MODIFIED Requirements

### Requirement: Administrator-assisted recovery
The system SHALL let a person holding the matching permission set a new temporary password for another user, and correct the mobile number of another user whose number is not verified. Both SHALL be limited to accounts with no platform role and no membership or pending invitation outside the organization. Neither SHALL be available on their own account.

#### Scenario: Temporary password reset
- **WHEN** an administrator sets a new temporary password for a user who belongs only to their organization
- **THEN** at their next sign-in the user must enter a passcode sent to their number and choose a new password, existing sessions for that user end, and the user is told by message

#### Scenario: Account shared with another organization
- **WHEN** an administrator tries to reset the password of a user who also belongs to, or is invited to, another organization
- **THEN** the request is refused with advice to use "Forgot password" or platform support, naming no other organization, and nothing changes

#### Scenario: Platform staff account
- **WHEN** an administrator tries to reset the password of a member who has a platform role
- **THEN** the request is refused

#### Scenario: Number corrected before first sign-in
- **WHEN** an administrator corrects the mobile number of a user who has never signed in and belongs only to their organization
- **THEN** the user can sign in with the corrected number

#### Scenario: Number corrected before verification
- **WHEN** an administrator corrects the mobile number of an unverified user, even one who has signed in
- **THEN** the user can sign in with the corrected number and must verify it

#### Scenario: Verified number
- **WHEN** an administrator tries to correct a verified number
- **THEN** the request is refused

#### Scenario: Own account
- **WHEN** an administrator tries to reset their own password or correct their own mobile number from user administration
- **THEN** the request is refused

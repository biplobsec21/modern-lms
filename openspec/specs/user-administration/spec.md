# user-administration Specification

## Purpose

Lets an organization's administrators create user accounts and control each user's role, since people cannot register themselves.

## Requirements

### Requirement: Administrators create users
The system SHALL let a person holding the "create users" permission create a user in their organization by entering a name, mobile number, first role and temporary password, with email optional. The first role follows the usual grant limits. When the mobile number already belongs to an account, the system SHALL refuse to create a second account. If the administrator also holds "create invitations", the system SHALL offer to invite that account with the chosen role instead (ACC-04).

#### Scenario: User created
- **WHEN** an administrator submits a valid name, an unused mobile number, the teacher role and a temporary password
- **THEN** the user exists, belongs to the administrator's organization with that role, and can sign in with the temporary password

#### Scenario: Not an administrator
- **WHEN** a person without the "create users" permission tries to open the user creation page or submit it
- **THEN** access is refused and no account is created

#### Scenario: Role beyond the creator's permissions
- **WHEN** an administrator creates a user with a role that holds a permission the administrator lacks
- **THEN** creation is refused with a field error on the role and no account is created

#### Scenario: Number already belongs to an account
- **WHEN** the mobile number entered already belongs to an account
- **THEN** creation is refused with a field error and no duplicate account is made

#### Scenario: Invite the existing account instead
- **WHEN** creation is refused because the number belongs to an account in another organization, and the administrator chooses to invite it
- **THEN** an invitation is created for that account with the chosen role, under the same rules as any invitation, and no account is created

### Requirement: Role assignment and change
The system SHALL let a person holding the "manage role assignments" permission view the roles a user holds in their organization, grant another of the organization's roles, and revoke a role the user holds. They SHALL be limited to roles they are allowed to grant. Nobody SHALL be able to change their own roles through user administration.

#### Scenario: Role changed
- **WHEN** an administrator grants a member the teacher role
- **THEN** the member has the teacher permissions on their next request

#### Scenario: Role revoked
- **WHEN** an administrator revokes a member's teacher role
- **THEN** the member loses the teacher permissions on their next request

#### Scenario: Escalation refused
- **WHEN** an administrator tries to grant a role containing a permission they do not hold
- **THEN** the change is refused

#### Scenario: Own role
- **WHEN** an administrator tries to grant or revoke one of their own roles
- **THEN** the change is refused

### Requirement: Users are managed only within the administrator's organization
The system SHALL restrict listing, creating and changing users to the administrator's own organization, SHALL address users by their public identifier, and SHALL answer "not found" for any user or organization outside it.

#### Scenario: Other organization
- **WHEN** an administrator requests a user or user list belonging to another organization
- **THEN** the request is refused and no data from that organization is returned

#### Scenario: Not found, not forbidden
- **WHEN** an administrator of organization B opens the edit page of a user who belongs only to organization A, or opens organization A's user list
- **THEN** the response is "not found"

#### Scenario: User in both organizations
- **WHEN** an administrator of organization B edits a user who belongs to organizations A and B
- **THEN** only the user's role and details in organization B are shown and changed

### Requirement: Administrator-assisted recovery
The system SHALL let a person holding the matching permission set a new temporary password for another user in their organization, and correct the mobile number of another user who has not yet signed in. Neither action SHALL be available on their own account.

#### Scenario: Temporary password reset
- **WHEN** an administrator sets a new temporary password for a user
- **THEN** the user must choose a new password at their next sign-in and existing sessions for that user end

#### Scenario: Number corrected before first sign-in
- **WHEN** an administrator corrects the mobile number of a user who has never signed in
- **THEN** the user can sign in with the corrected number

#### Scenario: Own account
- **WHEN** an administrator tries to reset their own password or correct their own mobile number from user administration
- **THEN** the request is refused

### Requirement: First administrator
The system SHALL provide an operator-only way to create the first administrator of an organization without using the web interface.

#### Scenario: Bootstrap
- **WHEN** an operator runs the administrator creation command with a name and mobile number
- **THEN** an owner account and its organization exist and the account must change its password at first sign-in

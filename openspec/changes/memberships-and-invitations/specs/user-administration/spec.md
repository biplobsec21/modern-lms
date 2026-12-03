# Spec Delta

## MODIFIED Requirements

### Requirement: Administrators create users
The system SHALL let a person holding the "create users" permission create a user in their organization by entering a name, mobile number, first role and temporary password, with email optional. The first role follows the same limits as any other role grant. When the mobile number already belongs to an account, the system SHALL refuse to create a second account. If the administrator also holds "create invitations", the system SHALL offer to invite that account with the chosen role instead (ACC-04).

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

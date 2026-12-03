# Spec Delta

## MODIFIED Requirements

### Requirement: Organization actions are audited
The system SHALL record an audit entry when any of these succeeds (AUD-01, AUD-06, ROL-09):

- organization created, renamed, suspended, reactivated or archived, or its profile changed;
- period created, edited or deleted;
- member removed, suspended or reinstated;
- invitation created, resent, cancelled, accepted or declined, and the invitee joining;
- user created, password reset or mobile number corrected;
- role granted or revoked, or custom role created, edited or deleted.

#### Scenario: Administrator changes a role
- **WHEN** an administrator grants a member the teacher role
- **THEN** one entry records:
  - the administrator as actor;
  - the grant as action;
  - the member as subject;
  - the organization and the time;
  - the role granted.

#### Scenario: Invitation accepted
- **WHEN** a person accepts an invitation
- **THEN** one entry records the acceptance, and one records the person joining with the invited role

#### Scenario: Member suspended
- **WHEN** an administrator suspends a member with a reason
- **THEN** one entry records the administrator as actor, the member as subject, the status change from active to suspended and the reason

#### Scenario: Invitation resent
- **WHEN** an administrator resends an invitation
- **THEN** one entry records the resend with the new expiry, naming the invitation by its public identifier and never by its code

#### Scenario: Profile updated
- **WHEN** an owner changes the time zone from Asia/Dhaka to Asia/Kolkata and adds a contact email
- **THEN** one entry records the owner, the organization, the time zone change and the email added

#### Scenario: Organization suspended
- **WHEN** a platform administrator suspends an organization with a reason
- **THEN** one entry in that organization's history records the platform administrator as actor, the status change from active to suspended and the reason

### Requirement: Content of an entry
Each entry SHALL hold the actor (or "system"), the action, the subject's type and public identifier, the organization for organization actions, the time in UTC, the changed fields with previous and new values, a reason when one was given, the request identifier, IP address and user agent, and the impersonator or support grant where applicable (AUD-02, AUD-08).

#### Scenario: Request correlation
- **WHEN** a request carries a request identifier and changes two records
- **THEN** both entries carry that same request identifier

#### Scenario: Scheduled work
- **WHEN** the scheduled retention run deletes old entries
- **THEN** its own entry names the system as actor and carries no IP address

#### Scenario: Entry under a support grant
- **WHEN** any entry is written while a person acts under a support grant
- **THEN** the entry carries that grant, and the audit history shows it with the grant's reason

#### Scenario: Entry outside a support grant
- **WHEN** an owner changes the profile with no support grant involved
- **THEN** the entry carries no support grant

## ADDED Requirements

### Requirement: Support grant actions are audited
The system SHALL record an audit entry in the organization's history when a support grant for it is requested, approved, denied, cancelled or ended, and for each page or file opened under it (AUD-06, AUD-08, PRV-16).

#### Scenario: Support grant approved
- **WHEN** an owner approves a support grant
- **THEN** one entry records the owner as actor, the grant by its public identifier as subject, and the start and end times

### Requirement: Platform staff changes are audited
The system SHALL record in the platform audit history each grant and revocation of a platform role, naming the person and the role, with "system" as actor when an operator ran the command (AUD-06).

#### Scenario: Role granted
- **WHEN** an operator grants a person the platform administrator role
- **THEN** one platform entry records the grant with the person as subject and the role, and no organization's history shows it

### Requirement: Refused changes under a support grant are security events
The system SHALL record each change refused during a support visit as a security event, so that it is also written to the security log outside the database (AUD-06, SEC-01).

#### Scenario: Refused submission
- **WHEN** the holder of an active support grant submits a form in the organization
- **THEN** an entry records the refusal with the method and page, under the grant, and the security log receives the same event

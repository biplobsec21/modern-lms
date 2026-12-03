# Spec Delta

## MODIFIED Requirements

### Requirement: Organization actions are audited
The system SHALL record an audit entry when any of these succeeds (AUD-01, ROL-09):

- an operator creates the organization, or it is renamed;
- the organization's contact details, time zone or default language change;
- an academic or training period is created, edited or deleted;
- a member is removed, suspended or reinstated;
- an invitation is created, resent, cancelled, accepted or declined, including the person joining;
- an administrator creates a user, resets a password or corrects a mobile number;
- a role is granted to or revoked from a member;
- a custom role is created, edited or deleted.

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

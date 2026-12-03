# invitations Specification

## Purpose

Inviting an existing account into an organization by mobile number with a role, and the invitation's life from sending to acceptance, decline, resend, revocation or expiry (ORG-06, ACC-04, ACC-05, SEC-04, SEC-16).

## Requirements

### Requirement: Inviting an existing account by mobile number
The system SHALL let a member holding "create invitations" invite a person to the organization by entering a mobile number, in any format the sign-in form accepts, and a role. An invitation SHALL be created only for an existing account using that number; otherwise the request SHALL be refused with a field error pointing to adding a new user. The role SHALL follow the same limits as any other role grant (ROL-06).

#### Scenario: Invitation sent
- **WHEN** an administrator invites a number that belongs to an account in another organization, with the teacher role
- **THEN** a pending invitation exists for that account with the teacher role and an expiry three days ahead

#### Scenario: Number typed in another format
- **WHEN** the administrator types the number with a country code, spaces or dashes
- **THEN** the invitation is created for the same account as the plain local number

#### Scenario: No account uses the number
- **WHEN** an administrator invites a number that belongs to no account
- **THEN** the request is refused with a field error saying to add the person as a new user, and nothing is sent

#### Scenario: Already a member
- **WHEN** the number belongs to an active member of the organization
- **THEN** the request is refused with a field error that the person is already a member

#### Scenario: Suspended member
- **WHEN** the number belongs to a suspended member of the organization
- **THEN** the request is refused with a field error saying to reinstate the member instead

#### Scenario: Invitation already pending
- **WHEN** the account already has a pending invitation to this organization
- **THEN** the request is refused with a field error saying an invitation is already pending

#### Scenario: No permission
- **WHEN** a member without "create invitations" submits an invitation
- **THEN** the request is refused and nothing is created or sent

#### Scenario: Role beyond the inviter's permissions
- **WHEN** an administrator invites with a role holding a permission the administrator lacks
- **THEN** the request is refused with a field error on the role and nothing is created

### Requirement: Invitation notice
After the invitation is stored, the system SHALL notify the invited account:

- by SMS to its mobile number;
- by email when the account has an email address;
- in the application, on the person's dashboard and on the page shown to people with no organization.

The notice SHALL name the organization and the inviter. It SHALL NOT include the role's permissions or any data of the organization. Nothing SHALL be sent when the invitation is not stored.

#### Scenario: Account with a mobile number only
- **WHEN** an invitation is created for an account with no email
- **THEN** an SMS is sent to the account's number and the invitation appears on the person's dashboard

#### Scenario: Account with an email
- **WHEN** an invitation is created for an account that also has an email
- **THEN** both an SMS and an email are sent

#### Scenario: Creation rolled back
- **WHEN** the surrounding transaction fails after the invitation was written
- **THEN** no SMS or email is sent

### Requirement: Invitation is bound to the invited account
An invitation SHALL be accepted or declined only by the account it was created for, while that account is signed in. The invitation code SHALL be long, random and single-purpose. It SHALL stop working once the invitation is accepted, declined, revoked or expired, or once it is replaced by a resend (SEC-16). Any other signed-in account presenting the code SHALL be refused without being told whom the invitation is for.

#### Scenario: Another account uses the link
- **WHEN** a signed-in person whose account is not the invited one opens the invitation's accept link
- **THEN** the request is refused and the invitation stays pending

#### Scenario: Number changed after the invitation
- **WHEN** the invited account's mobile number is corrected after the invitation was sent
- **THEN** the same account can still accept it

### Requirement: Invitation codes reach only the invited account
The invitation code SHALL appear only in the notices sent to the invited account and on that account's own pages. Organization pages and their addresses SHALL name an invitation by its public identifier, never by its code.

#### Scenario: Administrator's view
- **WHEN** an administrator opens the settings page with pending invitations, or resends or revokes one
- **THEN** neither the page data nor the addresses used contain any invitation code

### Requirement: Accepting and declining
The invited person SHALL be able to accept or decline a pending invitation:

- Accepting SHALL make them an active member of the organization with the invited role. They then land on that organization's dashboard, and the organization appears in their switcher.
- Declining SHALL end the invitation without a membership.

A person who is already a member when they accept SHALL keep their membership unchanged and the invitation SHALL be marked accepted.

#### Scenario: Accept
- **WHEN** the invited person accepts from their dashboard
- **THEN** they are an active member with the invited role, land on the new organization's dashboard, and keep their membership of their first organization

#### Scenario: Staff in one organization and learner in another
- **WHEN** a teacher of organization A accepts a learner invitation from organization B
- **THEN** they hold the teacher role in A and the learner role in B with one account, and each organization shows only its own role (ACC-05)

#### Scenario: Decline
- **WHEN** the invited person declines
- **THEN** no membership is created and the invitation no longer appears to them or as pending to the organization

#### Scenario: Expired invitation
- **WHEN** the invited person tries to accept an invitation past its expiry
- **THEN** the request is refused with a message that the invitation has expired

### Requirement: Resending an invitation
A member holding "create invitations" SHALL be able to resend an invitation that has not been accepted, declined or revoked. Resending SHALL:

- set a new expiry three days ahead;
- replace the invitation code, so earlier links stop working;
- send the notice again.

The same invitation SHALL NOT be resent more than once a minute.

#### Scenario: Resend
- **WHEN** an administrator resends a pending invitation
- **THEN** the person receives a new notice, the expiry moves three days ahead, and the link from the first notice no longer works

#### Scenario: Resend an expired invitation
- **WHEN** an administrator resends an invitation that expired but has not been removed yet
- **THEN** it becomes pending again with a new expiry

#### Scenario: Resend too soon
- **WHEN** the administrator resends the same invitation twice within a minute
- **THEN** the second request is refused with a message to wait, and nothing is sent

#### Scenario: No permission to resend
- **WHEN** a member without "create invitations" tries to resend
- **THEN** the request is refused and nothing is sent

### Requirement: Revoking an invitation
A member holding "cancel invitations" SHALL be able to revoke a pending or expired invitation. A revoked invitation SHALL disappear from the person's dashboard and SHALL no longer be accepted.

#### Scenario: Revoke
- **WHEN** an administrator revokes a pending invitation and the invited person then tries to accept it
- **THEN** the acceptance is refused and no membership is created

### Requirement: Invitations stay within their organization
Invitations SHALL be listed, resent and revoked only through their own organization's address. Another organization's invitation SHALL answer "not found".

#### Scenario: Another organization's invitation
- **WHEN** an owner of organization B tries to resend or revoke an invitation of organization A, under either organization's address
- **THEN** the request answers "not found" and the invitation is unchanged

### Requirement: Invitation rate limits
The system SHALL limit how many invitations one person can create or resend per minute. Requests over the limit SHALL be refused without creating or sending anything (SEC-04).

#### Scenario: Too many invitations
- **WHEN** an administrator submits more invitations in one minute than the limit allows
- **THEN** the extra requests are refused with a "too many requests" response and no notices are sent for them

### Requirement: Expired invitations are removed
The system SHALL delete invitations whose expiry has passed, on a daily schedule, without changing any membership.

#### Scenario: Daily removal
- **WHEN** the daily removal runs
- **THEN** expired invitations are gone and pending ones remain

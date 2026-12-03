# platform-administration Specification

## Purpose

Gives platform staff an authority of their own, separate from organization roles, and a console from which platform administrators create organizations and change their lifecycle status.

## Requirements

### Requirement: Platform roles are separate from organization roles
The system SHALL give a person at most one platform role: platform administrator or platform support. A platform role SHALL NOT make the person a member of any organization or give them any organization permission (ROL-12).

#### Scenario: Platform administrator opens an organization page
- **WHEN** a platform administrator who is not a member of organization A and holds no support grant for it opens `/{organization-a}/dashboard`
- **THEN** the response is "not found"

#### Scenario: Member who is also platform staff
- **WHEN** a platform support person is also an active teacher in organization B
- **THEN** in organization B they have exactly the teacher's permissions, no more

### Requirement: Only operators grant platform roles
The system SHALL let only an operator, at the server's command line, grant or revoke a platform role. No page or request SHALL grant, change or revoke one. Each grant and revocation SHALL be recorded in the platform audit history.

#### Scenario: Operator grants a role
- **WHEN** an operator runs the platform staff command for an existing person with the role "support"
- **THEN** that person holds platform support, and one platform entry records the grant

#### Scenario: Unknown person
- **WHEN** an operator runs the command with a mobile number that belongs to nobody
- **THEN** no account is created, no role is granted and the command reports the error

#### Scenario: Role in a request
- **WHEN** a signed-in person sends a profile or settings update that includes a platform role field
- **THEN** their platform role is unchanged

#### Scenario: Revocation takes effect at once
- **WHEN** an operator revokes a signed-in platform administrator's role
- **THEN** that person's next request to a console page is refused

### Requirement: Platform staff must use two-factor authentication
The system SHALL let a person with a platform role use console pages and support views only after they have confirmed two-factor authentication. Until then, every console page SHALL send them to the two-factor setup page with a message saying why (ACC-02, SEC-03).

#### Scenario: Without two-factor
- **WHEN** a platform administrator who has not confirmed two-factor authentication opens the console
- **THEN** they are sent to the two-factor setup page and see no console data

#### Scenario: Two-factor turned off
- **WHEN** a platform administrator disables two-factor authentication and then opens the console
- **THEN** they are sent to the two-factor setup page

#### Scenario: With two-factor
- **WHEN** a platform administrator with confirmed two-factor authentication opens the console
- **THEN** the console is shown

### Requirement: Console is reserved to platform staff
The system SHALL serve the platform console outside every organization's address, at `/platform/...`. The console SHALL answer "not found" to everyone without a platform role. Actions on organizations SHALL be available only to platform administrators; platform support SHALL see only the organization list and their own support grants.

#### Scenario: Organization owner
- **WHEN** an organization owner with no platform role opens `/platform/organizations`
- **THEN** the response is "not found"

#### Scenario: Support cannot suspend
- **WHEN** a platform support person sends a request to suspend an organization
- **THEN** the request is refused and the organization stays active

#### Scenario: Not signed in
- **WHEN** a visitor who is not signed in opens a console page
- **THEN** they are sent to the sign-in page

### Requirement: Organization list
The console SHALL list every organization with its name, slug, status, number of active owners, number of active members and creation date, newest first, page by page. It SHALL be searchable by name or slug and filterable by status. It SHALL NOT show members' names, contact details or any data inside the organization.

#### Scenario: Filter suspended
- **WHEN** a platform administrator filters the list by "suspended"
- **THEN** only suspended organizations are listed

#### Scenario: No organization data
- **WHEN** the organization list is shown
- **THEN** it identifies organizations by name, slug and public identifier, and holds no member names, mobile numbers or numeric identifiers

### Requirement: Platform administrators create organizations
A platform administrator SHALL be able to create an organization from the console with a name and its first owner's name, mobile number, optional email and temporary password. The rules SHALL match the operator's command: the slug is derived and checked, the owner account is new, and the owner must choose a password at first sign-in (ORG-01).

#### Scenario: New organization
- **WHEN** a platform administrator creates "Dhaka Skills Academy" with an owner's name, a new mobile number and a temporary password
- **THEN** the organization exists and is active, the owner is its only owner and must choose a password at first sign-in, and the organization's history records the creation with the administrator as actor

#### Scenario: Number already belongs to an account
- **WHEN** the owner's mobile number already belongs to an account
- **THEN** a field error says so, and no organization or account is created

#### Scenario: Invalid mobile number
- **WHEN** the owner's mobile number is not a valid number
- **THEN** a field error is shown and no organization is created

### Requirement: Suspending, reactivating and archiving organizations
A platform administrator SHALL be able to suspend an active organization, reactivate a suspended or archived one, and archive an active or suspended one. Suspending and archiving SHALL require a reason. Each change SHALL take effect on members' next request (ORG-01).

#### Scenario: Suspend
- **WHEN** a platform administrator suspends an active organization with the reason "Unpaid invoice"
- **THEN** its status is suspended, and its members' next request shows the "not available" page

#### Scenario: Reason missing
- **WHEN** a platform administrator tries to archive an organization without a reason
- **THEN** a field error is shown and the status is unchanged

#### Scenario: Reactivate
- **WHEN** a platform administrator reactivates a suspended organization
- **THEN** its status is active and its members can use its pages again

#### Scenario: Change that is not allowed
- **WHEN** a platform administrator tries to suspend an organization that is already archived
- **THEN** the request is refused with a message and the status is unchanged

### Requirement: Status changes keep records
Suspending, archiving or reactivating an organization SHALL NOT delete or change any of its members, roles, records, files or audit entries (ORG-08).

#### Scenario: Archive and reactivate
- **WHEN** an organization with members, roles, periods and a logo is archived and later reactivated
- **THEN** the same members, roles, periods and logo are there, unchanged

### Requirement: Status changes are confirmed and recorded
Creating an organization or changing its status SHALL require the platform administrator to have confirmed their password recently. Each status change SHALL be recorded in the organization's audit history with the administrator as actor, the old and new status and the reason (SEC-05, AUD-01).

#### Scenario: Password not recently confirmed
- **WHEN** a platform administrator who has not confirmed their password in the last few hours submits a suspension
- **THEN** they are asked to confirm their password before the suspension is applied

#### Scenario: Entry visible to the organization
- **WHEN** an organization is suspended and later reactivated
- **THEN** an owner of that organization sees both changes in its audit history, each with the administrator's name and, for the suspension, the reason

### Requirement: Platform staff land on the console
The system SHALL send a person with a platform role who signs in and has no active organization to the console, instead of the page explaining they have no organization.

#### Scenario: Platform administrator signs in
- **WHEN** a platform administrator who belongs to no organization signs in
- **THEN** they land on the console, or on the two-factor setup page if they have not confirmed two-factor authentication

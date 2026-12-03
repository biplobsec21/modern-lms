# Spec Delta

## MODIFIED Requirements

### Requirement: Membership status
The system SHALL record each person's membership of an organization with a status of active or suspended. What the person may do SHALL come from their role assignments, not from the membership. A suspended membership SHALL count as no membership for access, whatever role assignments it has (business rule 2).

A member holding "manage members" SHALL be able to suspend an active membership, with an optional reason, and reinstate a suspended one (ACC-07). Suspension SHALL keep the person's role assignments, records and history. Reinstatement SHALL restore access with the same role assignments. The limits on removing a member SHALL apply to suspension: a person cannot suspend themselves or someone holding a permission they lack.

#### Scenario: Suspended member
- **WHEN** a person whose membership is suspended opens any page of that organization
- **THEN** the page answers "not found"

#### Scenario: Suspension takes effect at once
- **WHEN** a membership is suspended while the person is signed in
- **THEN** their very next request to that organization answers "not found"

#### Scenario: Member with no current assignment
- **WHEN** an active member whose assignments have all ended opens the organization
- **THEN** they can reach their dashboard and account pages, and are refused every page that needs a permission

#### Scenario: Administrator suspends a teacher
- **WHEN** an administrator suspends a teacher's membership with the reason "On leave"
- **THEN** the teacher is refused by that organization from their next request, still holds the teacher role assignment, and stays a member of their other organizations

#### Scenario: Reinstatement
- **WHEN** the administrator reinstates the suspended teacher
- **THEN** the teacher can open the organization again with the teacher role, without being granted it again

#### Scenario: Suspending oneself
- **WHEN** an administrator tries to suspend their own membership
- **THEN** the request is refused and the membership stays active

#### Scenario: Suspending someone with more permissions
- **WHEN** an administrator tries to suspend an owner
- **THEN** the request is refused and the membership stays active

#### Scenario: No permission to suspend
- **WHEN** a member without "manage members" tries to suspend or reinstate someone
- **THEN** the request is refused and the membership is unchanged

#### Scenario: Another organization's member
- **WHEN** an owner of organization B tries to suspend a member of organization A who does not belong to B
- **THEN** the request answers "not found" and the membership is unchanged

### Requirement: Switching organizations
The system SHALL let a person who belongs to several organizations switch between them, listing only organizations where their membership and the organization are active, and SHALL show only the selected organization's data (ORG-05, ACC-04). When a person opens an organization other than the one they used last, the system SHALL issue a new session identifier, keeping them signed in (SEC-05).

#### Scenario: Switch
- **WHEN** a person who belongs to two organizations picks the other one in the organization switcher
- **THEN** they land on that organization's dashboard and see only its data

#### Scenario: Suspended membership not listed
- **WHEN** a person has an active membership in one organization and a suspended one in another
- **THEN** the switcher lists only the first organization

#### Scenario: Session rotates on switch
- **WHEN** a person switches from organization A to organization B
- **THEN** the session identifier after the switch differs from the one before it and the person is still signed in

#### Scenario: Same organization
- **WHEN** a person opens another page of the organization they are already in
- **THEN** the session identifier does not change

### Requirement: Organization settings page
The system SHALL provide an organization settings page inside the organization's address. Each part of it SHALL be shown and accepted only for people holding its permission:

- renaming the organization needs "update organization";
- managing members, including suspending and reinstating them, needs "manage members";
- sending and resending invitations needs "create invitations", and revoking them needs "cancel invitations".

The members list SHALL show each member's status, active or suspended.

#### Scenario: Administrator renames
- **WHEN** an administrator changes the organization name on the settings page
- **THEN** the new name is shown everywhere and the slug is unchanged

#### Scenario: Member without permission
- **WHEN** a member without the update permission submits a new name
- **THEN** the request is refused and the name is unchanged

#### Scenario: Removing the last owner
- **WHEN** someone removes from the organization the only person holding a current owner assignment
- **THEN** the removal is refused with a message that the organization needs an owner

#### Scenario: Suspended members are listed
- **WHEN** an administrator opens the settings page of an organization with a suspended member
- **THEN** the member is listed as suspended with a reinstate action, and active members show a suspend action

#### Scenario: Pending invitations are listed
- **WHEN** an administrator opens the settings page
- **THEN** each pending invitation shows the invited mobile number, the role, the expiry and, for permitted members, resend and revoke actions

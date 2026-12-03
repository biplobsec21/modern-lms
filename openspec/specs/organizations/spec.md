# organizations Specification

## Purpose

Defines what an organization is on the platform: its identity and lifecycle status, its branches, who belongs to it, and how a person who belongs to several organizations moves between them.

## Requirements

### Requirement: Organization record
The system SHALL keep for each organization a name, a slug, a public identifier, a status of active, suspended or archived, a time zone, a default language and optional contact details: an email address, a phone number and a postal address (ORG-02). The time zone SHALL be an IANA time zone, and the default language SHALL be one the platform ships, currently English or Bangla.

#### Scenario: New organization defaults
- **WHEN** an operator creates an organization with only a name
- **THEN** it is active, has a slug derived from the name, uses the platform's default time zone and language, and has no contact details

#### Scenario: Unknown status refused
- **WHEN** something tries to store a status other than active, suspended or archived
- **THEN** the change is rejected

### Requirement: Organizations are created only by operators
The system SHALL let only an operator, through the create-administrator command, or a platform administrator, through the platform console, create an organization together with its first owner. Organization members SHALL NOT be able to create or delete organizations, and no organization is personal to one user (ORG-01).

#### Scenario: Operator creates an organization
- **WHEN** an operator runs the create-administrator command with an organization name and an owner's details
- **THEN** the organization exists with that person as its owner

#### Scenario: Platform administrator creates an organization
- **WHEN** a platform administrator creates an organization from the console with an owner's details
- **THEN** the organization exists with that person as its owner

#### Scenario: User cannot create one
- **WHEN** a signed-in user without a platform administrator role sends a request to create an organization
- **THEN** no organization is created

#### Scenario: User cannot delete one
- **WHEN** an organization owner sends a request to delete their organization
- **THEN** the organization still exists

### Requirement: Stable organization slug
The system SHALL fix an organization's slug when the organization is created, SHALL keep it unchanged when the organization is renamed, and SHALL refuse slugs that are reserved words or already used (TEN-02).

#### Scenario: Rename keeps the address
- **WHEN** an owner renames the organization
- **THEN** its name changes and its pages stay at the same address

#### Scenario: Reserved word
- **WHEN** an organization is created whose name would produce a reserved slug such as "settings" or "login"
- **THEN** it receives a different slug that does not clash with any reserved word or application path

#### Scenario: Duplicate name
- **WHEN** a second organization is created with the same name as an existing one
- **THEN** it receives its own unique slug

### Requirement: Organization lifecycle status limits access
The system SHALL let members use an organization's pages only while the organization is active. A suspended or archived organization SHALL become usable again as soon as a platform administrator reactivates it, with all its records as they were (ORG-01, ORG-08).

#### Scenario: Suspended organization
- **WHEN** a member opens a page of a suspended organization
- **THEN** they see a message that the organization is not available and no organization data

#### Scenario: Archived organization
- **WHEN** a member opens a page of an archived organization
- **THEN** they see a message that the organization is not available and no organization data

#### Scenario: Reactivated organization
- **WHEN** a member opens a page of an organization that was suspended and has been reactivated
- **THEN** the page is shown with the same data as before the suspension

### Requirement: Branches
The system SHALL let an organization have branches, each with a name and a code that is unique within that organization, and SHALL keep every branch inside exactly one organization (ORG-04).

#### Scenario: Same code in two organizations
- **WHEN** two organizations each create a branch with code "DHK"
- **THEN** both branches exist

#### Scenario: Duplicate code in one organization
- **WHEN** an organization creates a second branch with a code it already uses
- **THEN** the branch is refused with a message that the code is taken

### Requirement: Membership status
The system SHALL record each membership as active or suspended. Permissions SHALL come from role assignments, and a suspended membership SHALL count as no membership for access (business rule 2).

A member holding "manage members" SHALL be able to suspend an active membership, with an optional reason, and reinstate it (ACC-07). Suspension SHALL keep role assignments, records and history for reinstatement. No one may suspend themselves or someone holding a permission they lack.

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

### Requirement: Landing after sign-in
The system SHALL send a person who signs in to the organization they used last when that membership is still active, otherwise to their first active organization by name. A person with no active membership SHALL land on the platform console if they hold a platform role, otherwise on a page explaining they have no organization yet.

#### Scenario: Last organization
- **WHEN** a person who last used organization B signs in again
- **THEN** they land on organization B's dashboard

#### Scenario: Last organization no longer available
- **WHEN** a person whose membership of their last organization was suspended signs in
- **THEN** they land on another organization where they are active

#### Scenario: No organization
- **WHEN** a person with no active membership and no platform role signs in
- **THEN** they see a page saying they need an invitation from an organization, with a sign-out option, and no organization data

#### Scenario: Platform staff without an organization
- **WHEN** a platform support person with no active membership signs in
- **THEN** they land on the platform console

#### Scenario: Support view is not remembered
- **WHEN** a platform support person who last opened organization A through a support grant signs in again
- **THEN** they do not land on organization A

### Requirement: Organization settings page
The system SHALL provide an organization settings page inside the organization's address. Each part SHALL be shown and accepted only for holders of its permission:

- the profile (name, logo, contact details, time zone, default language) needs "update organization";
- members, including suspension, need "manage members";
- invitations need "create invitations", and revoking them "cancel invitations".

The page SHALL show the status read-only, and each member's status.

#### Scenario: Administrator renames
- **WHEN** an administrator changes the organization name on the settings page
- **THEN** the new name is shown everywhere and the slug is unchanged

#### Scenario: Owner updates the profile
- **WHEN** an owner sets a contact email, a phone number, an address, the time zone "Asia/Kolkata" and the default language Bangla
- **THEN** the settings page shows the new values and the organization's status as text that cannot be edited

#### Scenario: Invalid profile values
- **WHEN** someone submits a time zone that is not an IANA time zone, a language the platform does not ship, an invalid email address or an invalid phone number
- **THEN** the save is refused with a field error and nothing changes

#### Scenario: Member without permission
- **WHEN** a member without the update permission submits a new name or other profile values
- **THEN** the request is refused and the profile is unchanged

#### Scenario: Removing the last owner
- **WHEN** someone removes from the organization the only person holding a current owner assignment
- **THEN** the removal is refused with a message that the organization needs an owner

#### Scenario: Suspended members are listed
- **WHEN** an administrator opens the settings page of an organization with a suspended member
- **THEN** the member is listed as suspended with a reinstate action, and active members show a suspend action

#### Scenario: Pending invitations are listed
- **WHEN** an administrator opens the settings page
- **THEN** each pending invitation shows the invited mobile number, the role, the expiry and, for permitted members, resend and revoke actions

### Requirement: Organization time zone and language apply to its pages
The system SHALL show dates and times on an organization's pages in that organization's time zone, and SHALL show those pages, including messages from the server, in the organization's default language. Account pages that show an organization in their navigation SHALL follow that organization; pages with none, such as sign-in, SHALL use the platform's default language. A change to the time zone or language SHALL apply from the next page shown.

#### Scenario: Dates in the organization's zone
- **WHEN** a member whose device is set to London opens the users list of an organization in Asia/Dhaka
- **THEN** a user created at 20:00 UTC on 1 March is shown as created on 2 March

#### Scenario: Bangla organization
- **WHEN** a member opens a page of an organization whose default language is Bangla
- **THEN** the interface text and a success message after saving are in Bangla

#### Scenario: Switching to an English organization
- **WHEN** the same member switches to an organization whose default language is English
- **THEN** that organization's pages are in English

#### Scenario: Account settings follow the organization
- **WHEN** a member of a Bangla organization opens their own profile settings from that organization
- **THEN** the profile page is in Bangla

#### Scenario: Sign-in page
- **WHEN** someone opens the sign-in page
- **THEN** it is shown in the platform's default language

### Requirement: Organization logo
A holder of "update organization" SHALL be able to upload a logo for the organization, as a PNG, JPEG or WebP image of at most 2 MB, and to remove it (ORG-09 in part). A new logo SHALL take effect only once its file is clean (RES-09); until then the previous logo, or none, SHALL stay in place and the settings page SHALL show that the new one is being checked. The clean logo SHALL be shown to the organization's active members in the navigation and the organization switcher, and to no one else.

#### Scenario: Logo uploaded
- **WHEN** an owner uploads a PNG logo and its check comes back clean
- **THEN** the logo appears in the organization's navigation for its members, and one profile update entry records the logo change

#### Scenario: Logo still being checked
- **WHEN** an owner uploads a new logo while the previous one is in use
- **THEN** the previous logo stays in the navigation and the settings page shows the new one as being checked until the check finishes

#### Scenario: Infected logo
- **WHEN** an uploaded logo is found infected
- **THEN** the organization keeps its previous logo, and the settings page tells the owner the file was refused

#### Scenario: Logo removed
- **WHEN** an administrator removes the logo
- **THEN** the navigation shows the default mark and one profile update entry records the removal

#### Scenario: Member without permission
- **WHEN** a teacher sends a logo upload or removal for the organization
- **THEN** the request is refused and the logo is unchanged

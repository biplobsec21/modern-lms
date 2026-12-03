# Spec Delta

## MODIFIED Requirements

### Requirement: Organization record
The system SHALL keep for each organization a name, a slug, a public identifier, a status of active, suspended or archived, a time zone, a default language and optional contact details: an email address, a phone number and a postal address (ORG-02). The time zone SHALL be an IANA time zone, and the default language SHALL be one the platform ships, currently English or Bangla.

#### Scenario: New organization defaults
- **WHEN** an operator creates an organization with only a name
- **THEN** it is active, has a slug derived from the name, uses the platform's default time zone and language, and has no contact details

#### Scenario: Unknown status refused
- **WHEN** something tries to store a status other than active, suspended or archived
- **THEN** the change is rejected

### Requirement: Organization settings page
The system SHALL provide an organization settings page inside the organization's address. Each part SHALL be shown and accepted only for holders of its permission:

- the profile (name, contact details, time zone, default language) needs "update organization";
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

## ADDED Requirements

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

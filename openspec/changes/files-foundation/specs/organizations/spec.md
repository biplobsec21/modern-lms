# Spec Delta

## MODIFIED Requirements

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

## ADDED Requirements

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

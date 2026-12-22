# Spec Delta

## MODIFIED Requirements

### Requirement: Organization time zone and language apply to its pages
The system SHALL show dates and times on an organization's pages in that organization's time zone, and SHALL show those pages, including messages from the server, in the organization's default language. A person's own language or time zone, when set, SHALL be used instead. Account pages that show an organization in their navigation SHALL follow that organization; pages with none, such as sign-in, SHALL use the platform's default language. A change SHALL apply from the next page shown.

#### Scenario: Dates in the organization's zone
- **WHEN** a member with no personal time zone, whose device is set to London, opens the users list of an organization in Asia/Dhaka
- **THEN** a user created at 20:00 UTC on 1 March is shown as created on 2 March

#### Scenario: Bangla organization
- **WHEN** a member with no personal language opens a page of an organization whose default language is Bangla
- **THEN** the interface text and a success message after saving are in Bangla

#### Scenario: Switching to an English organization
- **WHEN** the same member switches to an organization whose default language is English
- **THEN** that organization's pages are in English

#### Scenario: Account settings follow the organization
- **WHEN** a member of a Bangla organization with no personal language opens their own profile settings from that organization
- **THEN** the profile page is in Bangla

#### Scenario: Sign-in page
- **WHEN** someone opens the sign-in page
- **THEN** it is shown in the platform's default language

#### Scenario: Personal choice
- **WHEN** a member who chose English and Europe/London opens a Bangla organization in Asia/Dhaka
- **THEN** pages are in English, times are shown in London time and calendar dates such as period starts are unchanged

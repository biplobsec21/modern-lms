# Spec Delta

## Purpose

Lets an organization's staff see their organization as another member sees it, to help them, without being able to act as them.

## ADDED Requirements

### Requirement: Starting a view
The system SHALL let a person holding "view as another member" (owners and administrators by default) start viewing as an active member of the same organization, after confirming their password and second factor and giving a reason (ACC-13).

#### Scenario: Started
- **WHEN** an administrator views as a learner with the reason "Cannot see the timetable"
- **THEN** they see the organization's pages as that learner would

#### Scenario: Without permission
- **WHEN** a teacher sends a request to view as a learner
- **THEN** it is refused

#### Scenario: Target holds more
- **WHEN** an administrator tries to view as an owner
- **THEN** it is refused

#### Scenario: Not allowed targets
- **WHEN** the target is the person themselves, a suspended member, platform staff, or a member of another organization only
- **THEN** it is refused, the last with "not found"

### Requirement: Read only
While viewing, the system SHALL refuse every request that could change data and every export, including changes to credentials, second factors, signatures and assessment attempts, and SHALL record each refusal.

#### Scenario: Form submitted
- **WHEN** a form is submitted during a view
- **THEN** nothing changes and a refused-change entry is recorded

#### Scenario: Export
- **WHEN** an export is requested during a view
- **THEN** it is refused

### Requirement: Confined to the organization
A view SHALL show only data of the organization it started in. The viewed person's account pages, invitations, notices and other organizations SHALL NOT be reachable or listed.

#### Scenario: Member of two organizations
- **WHEN** the viewed person also belongs to organization B
- **THEN** organization B appears nowhere and its address is not opened

#### Scenario: Account settings
- **WHEN** account settings are requested during a view
- **THEN** they are not shown

### Requirement: Visible and limited
A view SHALL show a banner on every page naming the viewed person and offering to end it. It SHALL end when ended, after 30 minutes, at sign-out, or when the viewer loses the permission or the target stops being an active member.

#### Scenario: Ended
- **WHEN** the viewer ends the view
- **THEN** they are back in their own account

#### Scenario: Expired
- **WHEN** 30 minutes pass
- **THEN** the next request is the viewer's own again

#### Scenario: Permission revoked
- **WHEN** the viewer's role is revoked during a view
- **THEN** the next request ends the view and is refused

### Requirement: Views are recorded
The system SHALL record the start, end and each page opened in the organization's history, and every entry written during a view SHALL name the viewer as impersonator and the viewed person (AUD-02).

#### Scenario: Owner reviews
- **WHEN** an owner opens the audit history after a view
- **THEN** they see who viewed as whom, why, when and which pages

#### Scenario: Viewed person's sign-in history
- **WHEN** a view takes place
- **THEN** no sign-in is recorded for the viewed person and their last organization is unchanged
